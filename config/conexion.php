<?php

namespace config;

use PDO;
use config\config;

// PHP 8.5 depreco las constantes PDO::MYSQL_ATTR_* a favor de la clase
// Pdo\Mysql. Se usan las nuevas y, si no existieran, se cae a las viejas.
if (!defined('PDO_MYSQL_INIT_COMMAND')) {
    define('PDO_MYSQL_INIT_COMMAND', class_exists('Pdo\\Mysql') ? \Pdo\Mysql::ATTR_INIT_COMMAND : PDO_MYSQL_INIT_COMMAND);
    define('PDO_MYSQL_BUFFERED_QUERY', class_exists('Pdo\\Mysql') ? \Pdo\Mysql::ATTR_USE_BUFFERED_QUERY : PDO_MYSQL_BUFFERED_QUERY);
}

class conexion
{

	public $con;
	private $statement;
	private static $activeConnection = null;
	private static $activeDatabase = null;
	private $databaseName = null;

	public function __construct($db = null)
	{
		$dbName = ($db === null ? $GLOBALS["DB_NAME"][$_SESSION['db']] : $db);
		$this->databaseName = $dbName;

		// Todas las instancias creadas mientras hay una transacción activa
		// comparten la misma conexión PDO. De esta forma un flujo compuesto
		// por varios modelos (factura, detalle, stock, recibos) puede hacer
		// commit o rollback como una sola unidad.
		if (self::$activeConnection !== null && self::$activeDatabase === $dbName) {
			$this->con = self::$activeConnection;
			return;
		}

		try {
			if ($db == null) {
				$dbNow = $GLOBALS["DB_NAME"][$_SESSION['db']];
				$this->con = new \PDO(
					"mysql:host=" . DB_HOST . ";dbname=" . $dbNow . ";charset=utf8mb4;",
					$GLOBALS["DB_USER"],
					$GLOBALS["DB_PASS"],
					array(
						PDO::ATTR_PERSISTENT => false,
						PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
						PDO_MYSQL_INIT_COMMAND => "SET NAMES 'utf8mb4' COLLATE 'utf8mb4_0900_ai_ci'",
						PDO_MYSQL_BUFFERED_QUERY => true
					)
				);
			} else {
				$this->con = new \PDO(
					"mysql:host=" . DB_HOST . ";dbname=$db;charset=utf8mb4;",
					$GLOBALS["DB_USER"],
					$GLOBALS["DB_PASS"],
					array(
						PDO::ATTR_PERSISTENT => false,
						PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
						PDO_MYSQL_INIT_COMMAND => "SET NAMES 'utf8mb4' COLLATE 'utf8mb4_0900_ai_ci'",
						PDO_MYSQL_BUFFERED_QUERY => true
					)
				);
			}
		} catch (\PDOException $e) {
			// No imprimir credenciales ni terminar el proceso: quien llama
			// puede revertir/compensar y el manejador global responde 500.
			throw new \RuntimeException('No se pudo conectar con la base de datos.', 0, $e);
		}

		// MySQL suele correr en UTC, mientras la aplicación y las fechas
		// visibles usan Costa Rica (UTC-6). Esto alinea NOW(),
		// CURRENT_TIMESTAMP y la lectura de columnas TIMESTAMP con la fecha
		// real del negocio. Costa Rica no aplica horario de verano.
		try {
			$this->con->exec("SET time_zone = '-06:00'");
		} catch (\Throwable $e) {
			throw new \RuntimeException('No se pudo configurar la zona horaria de la base de datos.', 0, $e);
		}
	}
	/**
	 * Inicia una transacción y la marca como compartida por este request.
	 * Devuelve false cuando ya existe una transacción activa (por ejemplo,
	 * un modelo llamado desde un controlador que ya abrió la transacción).
	 */
	public function beginTransaction()
	{
		try {
			if (!$this->con || $this->con->inTransaction()) {
				return false;
			}
			$ok = $this->con->beginTransaction();
			if ($ok) {
				self::$activeConnection = $this->con;
				self::$activeDatabase = $this->databaseName;
			}
			return $ok;
		} catch (\Throwable $e) {
			return false;
		}
	}

	public function commit()
	{
		try {
			if (!$this->con || !$this->con->inTransaction()) {
				return false;
			}
			$ok = $this->con->commit();
			if (self::$activeConnection === $this->con) {
				self::$activeConnection = null;
				self::$activeDatabase = null;
			}
			return $ok;
		} catch (\Throwable $e) {
			$this->clearActiveTransaction();
			return false;
		}
	}

	public function rollBack()
	{
		try {
			if (!$this->con || !$this->con->inTransaction()) {
				$this->clearActiveTransaction();
				return false;
			}
			$ok = $this->con->rollBack();
			$this->clearActiveTransaction();
			return $ok;
		} catch (\Throwable $e) {
			$this->clearActiveTransaction();
			return false;
		}
	}

	public function inTransaction()
	{
		return $this->con instanceof \PDO && $this->con->inTransaction();
	}

	private function clearActiveTransaction()
	{
		self::$activeConnection = null;
		self::$activeDatabase = null;
	}

	function disconnect()
	{
		// $this->statement->closeCursor();
		$this->statement = null;
		$this->con = null;
	}
	public function Sqlforeach($sql, $datos)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			//$isOk = $this->con->beginTransaction();
			foreach ($datos as $items) {
				# code...
				$this->statement->execute($items);
				if (!$this->statement) {
					//$this->con->rollBack();
					$this->disconnect();
					return  array('estado' => false, 'generalError' => false, 'rollback' => true,  'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				}
			}

			$estado = array('estado' => $this->statement, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			$return = $estado;
			$this->disconnect();
			return $return;
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	public function Multitransaction($sql, $datos)
	{

		try {
			$this->statement = $this->con->prepare($sql);
			//$isOk = $this->con->beginTransaction();
			$this->statement->execute($datos);
			if (!$this->statement) {
				//$this->con->rollBack();
				$this->disconnect();
				return  array('estado' => false, 'generalError' => false, 'rollback' => true,  'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			}
			$row = $this->statement->fetch(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			$estado = array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement, 'estado' => true, 'generalError' => false, 'rollback' => false,  'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			if ($estado['error'] == "00000" && $estado['estado'] == true) {
				//$this->con->commit();
				$this->disconnect();
				return $estado;
			} else {
				//$this->con->rollBack();
				$this->disconnect();
				return  array("rows" => 0, 'estado' => false, 'generalError' => false, 'rollback' => true,  'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			}
		} catch (\PDOException $e) {
			//$this->con->rollBack();
			$this->disconnect();
			return  array('data' => json_encode($datos), 'sql' => $sql, "rows" => 0, 'estado' => false, 'generalError' => $e, 'rollback' => true,);
		}
	}
	/**
	 * SIMPLE QUERY, NO RETORNA DATOS, SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param [type] $sql
	 * @param [type] $datos
	 * @return void
	 */
	public function SQ($sql, $datos)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute($datos);
			if (!$this->statement) {
				$stm = false;
			} else {
				$stm = true;
			}
			$lastID = '';
			//fi sql contain insert or INSERT return last id
			if (strpos($sql, 'INSERT') !== false || strpos($sql, 'insert') !== false) {
				$lastID = $this->con->lastInsertId();
			}
			$estado = array('estado' => $stm, 'lastID' => $lastID, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			$return = $estado;
			return $return;
		} catch (\PDOException $e) {
			return ["error" => $e];
		}
	}
	public function SQI($sql, $datos)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute($datos);
			if (!$this->statement) {
				$stm = false;
			} else {
				$stm = true;
			}
			$id = $this->con->lastInsertId();
			$estado = array('estado' => $stm, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo(), 'id' => $id);
			$return = $estado;
			// Obtener el ID de la última inserción
			return $return;
		} catch (\PDOException $e) {
			return ["error" => $e];
		}
	}

	/**
	 * SIMPLE QUERY, NO RETORNA DATOS, SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param String $sql
	 * @param Array $datos
	 * @return void
	 */
	public function SPCALLNR($sql, array $datos)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute($datos);
			$stm = $this->statement !== false;  // Verificar si la ejecución fue exitosa

			// Obtener el código de error y la información del error
			$error_code = $this->statement->errorCode();
			$error_info = $this->statement->errorInfo();

			// Verificar si hay un mensaje de error personalizado desde el trigger
			if (!empty($error_info[2])) {
				$error_message = $error_info[2];
				$estado = array('estado' => false, 'error' => $error_code, 'errorMsg' => $error_message);
			} else {
				$estado = array('estado' => $stm, 'error' => $error_code, 'errorMsg' => $error_info);
			}

			// si no existe error, retornar el estado y se agrega el último id insertado
			if ($estado['estado'] != false) {
				$estado['lastID'] = $this->con->lastInsertId();
			}

			return $estado;
		} catch (\PDOException $e) {
			// Manejar otros errores PDO aquí
			$this->disconnect();
			return array('estado' => false, 'error' => $e->getCode(), 'errorMsg' => $e->getMessage());
		}
	}

	/**
	 * SIMPLE QUERY, NO RETORNA DATOS, NO SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param String $sql
	 * @param Array $datos
	 * @return void
	 */
	public function SQNDNR($sql)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$stm = false;
			} else {
				$stm = true;
			}
			$estado = array('estado' => $stm, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			$return = $estado;
			return $return;
		} catch (\PDOException $e) {

			$this->disconnect();
			return $e;
		}
	}
	/**
	 * SIMPLE QUERY, Si RETORNA DATOS,NO SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param String $sql
	 * @return void
	 */
	public function SQNDMULTISQL($sql)
	{
		try {

			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				$return = $estado;
				return $estado;
			}
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			//return $row ;
			return array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement, 'estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	/**
	 * SIMPLE QUERY, Si RETORNA DATOS,NO SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param string $sql
	 * @return void
	 */
	public function SQND($sql)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				return $estado;
			}
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			$this->statement->closeCursor();
			//return $row ;
			return array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement, 'estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	/**
	 * SIMPLE QUERY, Si RETORNA DATOS,NO SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param [type] $sql
	 * @return void
	 */
	public function SQND_PARAMS($sql, array $datos)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute($datos);
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			$this->statement->closeCursor();
			return array("rows" => $cuenta, "data" => $row, 'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
		} catch (\PDOException $e) {
			$this->disconnect();
			return array("rows" => 0, "data" => array(), 'estado' => false, 'error' => $e->getCode(), 'errorMsg' => $e->getMessage());
		}
	}

	public function SPCALL($sql)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				$return = $estado;
				return $estado;
			}
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			//return $row ;
			$estado = array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement, 'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			// $this->disconnect();
			$this->statement->closeCursor();
			return $estado;
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	/**
	 * SP SIMPLE QUERY, Si RETORNA DATOS,NO SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param [type] $sql
	 * @return void
	 */
	public function TRANSACTION_ONE($sql)
	{

		try {

			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				$return = $estado;
				return $estado;
			}
			//$this->statement->commit();
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			//return $row ;
			$estado = array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement, 'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			return $estado;
		} catch (\PDOException $e) {
			$this->disconnect();
			//$this->statement->rollBack();
			echo "Fallo: " . $e->getMessage();
		}
	}
	/**
	 * SP SIMPLE QUERY, Si RETORNA DATOS,NO SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param [type] $sql
	 * @return void
	 */
	public function TRANSACTION_ALL($sql)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				$return = $estado;
				return $estado;
			} else {
				$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
				$cuenta = $this->statement->rowCount();
				//return $row ;
				$estado = array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement, 'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				return $estado;
			}
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	/**
	 * SIMPLE RETURN QUERY, SI RETORNA DATOS, LA PRIMERA FILA ENCONTRADA, SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param [type] $sql
	 * @param [type] $datos
	 * @return void
	 */
	public function SRQ($sql, $datos)
	{

		$this->statement = $this->con->prepare($sql);
		$this->statement->execute($datos);
		if (!$this->statement) {
			$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			return $estado;
		}
		$row = $this->statement->fetch(PDO::FETCH_ASSOC);
		$cuenta = $this->statement->rowCount();
		//return $row ;
		return array("rows" => $cuenta, "data" => $row,  'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
		//return array("rows" => $cuenta, "data" => $row);
	}
	/**
	 * SIMPLE RETURN QUERY, SI RETORNA DATOS, LA PRIMERA FILA ENCONTRADA
	 *
	 * @param [type] $sql
	 * @param [type] $datos
	 * @return [type] rows
	 */
	public function SQR_ONEROW($sql)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			if (!$this->statement) {
				$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
				return $estado;
			}
			$row = $this->statement->fetch(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			// $this->statement->closeCursor();
			//return $row ;
			$lastId = $this->con->lastInsertId();
			return array("rows" => $cuenta, "data" => $row, 'lastID' => $lastId, 'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			//return array("rows" => $cuenta, "data" => $row);
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	/**
	 * SIMPLE RETURN QUERY, SI RETORNA DATOS, LA PRIMERA FILA ENCONTRADA, SE PASAN LOS DATOS POR VARIABLE EN EL EXECUTE
	 *
	 * @param [type] $sql
	 * @param [type] $datos
	 * @return void
	 */
	public function SQR_ONEROW_PARAMS($sql, array $datos)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute($datos);
			$row = $this->statement->fetch(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			$this->statement->closeCursor();
			return array("rows" => $cuenta, "data" => $row, 'estado' => true, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
		} catch (\PDOException $e) {
			$this->disconnect();
			return array("rows" => 0, "data" => null, 'estado' => false, 'error' => $e->getCode(), 'errorMsg' => $e->getMessage());
		}
	}

	public function SPCALLR($sql, $datos)
	{

		$this->statement = $this->con->prepare($sql);
		$this->statement->execute($datos);
		if (!$this->statement) {
			$estado = array('estado' => false, 'error' => $this->statement->errorCode(), 'errorMsg' => $this->statement->errorInfo());
			return $estado;
		}
		$row = $this->statement->fetch(PDO::FETCH_ASSOC);
		$cuenta = $this->statement->rowCount();
		//return $row ;
		return array("rows" => $cuenta, "data" => $row, "SQL" => $this->statement);
	}
	/**
	 * MULTIPLE RETURN QUERY, SI RETORNA DATOS, TODAS FILA ENCONTRADA
	 *
	 * @param [type] $sql
	 * @return void
	 */
	public function MRQ($sql)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute();
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			if ($this->statement) {
				return $row;
			}
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
	/**
	 * MULTIPLE RETURN QUERY CON DATOS, SI RETORNA DATOS, TODAS FILA ENCONTRADA
	 *
	 * @param [type] $sql
	 * @param [type] $data
	 * @return void
	 */
	public function MRQD($sql, $data)
	{
		try {
			$this->statement = $this->con->prepare($sql);
			$this->statement->execute($data);
			$row = $this->statement->fetchAll(PDO::FETCH_ASSOC);
			$cuenta = $this->statement->rowCount();
			if ($this->statement) {
				return $row;
			}
		} catch (\PDOException $e) {
			$this->disconnect();
			return $e;
		}
	}
}
