-- Datos fiscales configurables del emisor y catálogo de CABYS sugeridos.
-- El módulo no depende de que el emisor se llame Lumiere.
SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE fe_config ADD COLUMN razon_social VARCHAR(150) NULL AFTER idfeconfig',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fe_config' AND COLUMN_NAME = 'razon_social'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE fe_config ADD COLUMN cedula_juridica VARCHAR(50) NULL AFTER razon_social',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fe_config' AND COLUMN_NAME = 'cedula_juridica'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE fe_config ADD COLUMN tipo_identificacion VARCHAR(2) NULL AFTER cedula_juridica',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fe_config' AND COLUMN_NAME = 'tipo_identificacion'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE fe_config ADD COLUMN nombre_comercial VARCHAR(150) NULL AFTER tipo_identificacion',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fe_config' AND COLUMN_NAME = 'nombre_comercial'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE fe_config ADD COLUMN telefono VARCHAR(30) NULL AFTER nombre_comercial',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fe_config' AND COLUMN_NAME = 'telefono'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE fe_config ADD COLUMN correo VARCHAR(150) NULL AFTER telefono',
        'SELECT 1')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fe_config' AND COLUMN_NAME = 'correo'
);
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Valores iniciales desde los datos generales, si están disponibles.
UPDATE fe_config c
JOIN generalinfo g ON g.idgeneral = 1
SET c.razon_social = COALESCE(NULLIF(c.razon_social, ''), g.razon_social),
    c.cedula_juridica = COALESCE(NULLIF(c.cedula_juridica, ''), g.cedula_juridica),
    c.telefono = COALESCE(NULLIF(c.telefono, ''), g.telefono),
    c.correo = COALESCE(NULLIF(c.correo, ''), g.correo_info),
    c.otras_senas = COALESCE(NULLIF(c.otras_senas, ''), g.direccion)
WHERE c.idfeconfig = 1;

CREATE TABLE IF NOT EXISTS cabys_sugeridos (
    idcabys INT NOT NULL AUTO_INCREMENT,
    codigo VARCHAR(13) NOT NULL,
    descripcion VARCHAR(250) NOT NULL,
    categoria VARCHAR(60) NOT NULL,
    palabras_clave VARCHAR(300) NOT NULL,
    impuesto DECIMAL(5,2) NOT NULL DEFAULT 13.00,
    orden INT NOT NULL DEFAULT 100,
    activo TINYINT NOT NULL DEFAULT 1,
    PRIMARY KEY (idcabys),
    UNIQUE KEY uq_cabys_codigo (codigo),
    KEY idx_cabys_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO cabys_sugeridos (codigo, descripcion, categoria, palabras_clave, impuesto, orden) VALUES
('2820403009900','Blusa para mujer o niña, n.c.p.','blusa','blusa,blusas,top,crop,tirantes',13.00,10),
('2820404009900','Camiseta para mujer o niña, n.c.p.','camiseta','camiseta,camiseta mujer,playera,polo,tshirt',13.00,20),
('2820203019900','Camisa manga larga para hombre o niño, n.c.p.','camisa','camisa,camisas,chemise,bluson',13.00,30),
('2820305019900','Pantalón largo para mujer o niña, n.c.p.','pantalon','pantalon,pantalón,jean,jeans,mezclilla,legging,short,bermuda,palazzo,skort',13.00,40),
('2820306009900','Falda y falda pantalón para mujer o niña, n.c.p.','falda','falda,faldas,falda pantalon,skort',13.00,50),
('2820307000000','Vestido para mujer o niña','vestido','vestido,vestidos,enterizo,mono,dress,maxi',13.00,60),
('2820802000100','Fajas y faja braga (faja calzón)','faja','faja,fajas,faja braga,faja calzon,calzon faja',13.00,70),
('2820802000300','Faja sostén','faja','faja sosten,faja sujetador',13.00,80),
('2820899000100','Corsé','corsé','corsé,corse,corset,brasier,bra',13.00,90),
('2824299000100','Cintos y cinturones de cuero natural, artificial o regenerado','cinturon','cinturon,cinturón,cintos,correa',13.00,100),
('2719099010000','Cinturones (fajas), de materia textil','cinturon','cinturon textil,faja textil',13.00,110),
('2922002010000','Bolsos de mano o carteras, de cuero natural o regenerado','bolso','bolso,bolsos,cartera,carteras,bolso de mano',13.00,120),
('2922002020000','Bolsos de mano o carteras, de materiales textiles','bolso','bolso textil,cartera textil,bolsa de tela',13.00,130),
('2922002990000','Bolsas de mano o carteras, de otros materiales, n.c.p.','bolso','bolso otros,cartera otros,mochila,bolsa',13.00,140),
('2826900000199','Gorra, n.c.p.','gorra','gorra,gorras,cachucha,sombrero',13.00,150),
('2820702000200','Bufandas','bufanda','bufanda,bufandas,chalina,pañuelo,panuelo',13.00,160),
('2952002000000','Calzado de madera, calzado especial diverso y calzado, n.c.p., para mujer','calzado','zapato,zapatos,calzado,tenis,zapatilla,sandalia,bota,mocasin',13.00,170),
('2952001000000','Calzado de madera, calzado especial diverso y calzado, n.c.p., para hombre','calzado','zapato hombre,zapatos hombre,calzado hombre',13.00,180),
('2934002010000','Calzado tipo tenis, con parte superior de materias textiles, para mujer','calzado','tenis mujer,zapatilla mujer,calzado deportivo mujer',13.00,190),
('2934001010000','Calzado tipo tenis, con parte superior de materias textiles, para hombre','calzado','tenis hombre,zapatilla hombre,calzado deportivo hombre',13.00,200),
('2820799019900','Complementos (accesorios) de vestir, n.c.p.','accesorio','accesorio,accesorios,adorno',13.00,210),
('2820999000000','Prendas y accesorios de vestir, n.c.p.','general','ropa,prenda,prendas,moda,varios,general,chaleco',13.00,900),
('2820301020000','Abrigos y chaquetas, para mujer o niña, excepto impermeables','abrigo','abrigo,abrigos,chaqueta,chaquetas,jacket,blazer',13.00,220),
('2820502010000','Traje de baño, para mujer o niña','baño','traje de baño,traje de bano,vestido de baño,vestido de bano,swimwear,bikini,bañador,banador',13.00,230),
('3899799990000','Joyas de fantasía (aretes, collares, gargantillas, pulseras, prendedores, entre otros), de otros materiales, n.c.p.','joyeria','joyeria,bisuteria,collar,collares,aretes,pulsera,pulseras,anillo,anillos,prendedor',13.00,240),
('3532399009900','Preparaciones de perfumería, tocador o cosmética, n.c.p.','belleza','belleza,cosmetico,cosmeticos,maquillaje,perfume,crema,labial,base',13.00,250),
('2820302000000','Conjunto de vestir para mujer o niña','conjunto','conjunto,conjuntos,set,outfit,enterizo',13.00,260),
('2820902000000','Prendas de vestir, para mujer o niña, n.c.p.','general-mujer','hoddie,hoodie,sudadera,sueter,prenda mujer,ropa mujer',13.00,280)
ON DUPLICATE KEY UPDATE
    descripcion = VALUES(descripcion),
    categoria = VALUES(categoria),
    palabras_clave = VALUES(palabras_clave),
    impuesto = VALUES(impuesto),
    orden = VALUES(orden),
    activo = 1;
