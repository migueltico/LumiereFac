<style>
    table tbody tr {
        border-bottom: 1px solid black;
    }

    tr:nth-child(3n) {
        background-color: #f5f5f5;
        color: black;
    }

    div.table-responsive .table tbody tr.onHover:hover {
        background-color: #2780e3 !important;
        color: black;
    }

    table {
        border-collapse: collapse;
    }
</style>

<div class="table-responsive">


    <table class="table" id="sortable" style="width: 100%;margin-top:2rem">
        <thead>

            <tr>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">#Doc.</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">Fecha.</th>
                <th data-type="0" data-inner="1" scope="col" style="text-align: left;">Doc.</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">Tipo Trans.</th>
                <!-- <th data-type="0" data-inner="0" scope="col" style="text-align: left;">Tipo Pago <span style="font-size:0.6rem"> (1=Efectivo, 2= Tarjeta, 3= Transferencia)</span></th> -->
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">Efectivo</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">Tarjetas</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">#Tarjetas</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">Transf.</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">SINPE</th>
                <th data-type="1" data-inner="1" scope="col" style="text-align: left;">Total</th>
            </tr>
        </thead>

        <tbody data-sorts="DESC">
            <?php
            $total_efectivo = 0;
            $total_tarjeta = 0;
            $total_transferencia = 0;
            $total_sinpe = 0;
            $total_diario = 0;

            $total = 0;
            $firtCount = false;
            ?>
            <?php foreach ($data as $rows) : ?>




                <tr class="TrRow bg-primary onHover" style="color:white;">
                    <td scope="row" style="text-align: left;font-weight:600">#Caja: <?= $rows['rows'][0]["caja"] ?></td>
                    <td colspan="1" scope="row" style="text-align: left;"></td>
                    <td colspan="3" scope="row" style="text-align: left;"></td>
                    <td colspan="3" scope="row" style="text-align: left;font-weight:600">Fecha: <?= !empty($rows['rows'][0]['fechaTime']) ? date('d-m-Y h:i A', strtotime($rows['rows'][0]['fechaTime'])) : $rows['rows'][0]['fecha'] ?></td>
                    <td colspan="1" scope="row" style="text-align: left;"></td>
                </tr>
                <?php
                $total_diarioRow = 0;
                $total_efectivoRow = 0;
                $total_tarjetaRow = 0;
                $total_transferenciaRow = 0;
                $total_sinpeRow = 0;
                ?>
                <?php foreach ($rows['rows'] as $rows) : ?>
                    <?php
                    $total_efectivo += $rows["efectivo"];
                    $total_tarjeta += $rows["tarjeta"];
                    $total_transferencia += $rows["transferencia"];
                    $total_sinpe += $rows["sinpe"];
                    $total_efectivoRow += $rows["efectivo"];
                    $total_tarjetaRow += (float)$rows["tarjeta"] + (float)$rows["multipago_total"];
                    $total_transferenciaRow += $rows["transferencia"];
                    $total_sinpeRow += $rows["sinpe"];

                    $total_diario += $rows["total"];
                    $total =  ($rows["total"] + $rows["multipago_total"]);
                    $total_diarioRow += $total;
                    $tipoPago = [];

                    $extra_tarjetas = "";
                    if ($rows["t_efectivo"] == '1') {

                        array_push($tipoPago, "1");
                    }
                    if ($rows["t_tarjeta"] == '1') {

                        array_push($tipoPago, "2");
                    }
                    if ($rows["t_transferencia"] == '1') {

                        array_push($tipoPago, "3");
                    }
                    if (($rows["t_sinpe"] ?? 0) == '1') {

                        array_push($tipoPago, "4");
                    }
                    $tipoPago = implode(",", $tipoPago);

                    if ($rows["n_tarjeta_multi"] != "" || $rows["n_tarjeta_multi"] != null) {
                        $tarjetas_varias = explode(";", $rows["n_tarjeta_multi"]);
                        foreach ($tarjetas_varias as $tarjeta) {
                            $tarjeta = explode(",", $tarjeta);
                            $extra_tarjetas .= ", " . $tarjeta[0];
                        }
                    }

                    //6451,4000,tarjeta;
                    //8741,6000,tarjeta;
                    //9541,10000,tarjeta
                    ?>

                    <tr class="TrRow">
                        <?php if ($rows["doc"] == "FAC") :  ?>
                            <td scope="row" data-value="<?= $rows["docNum"] ?>" style="text-align: left;text-decoration:underline">
                                <a href="#" class="getDataFacModal" data-id="<?= $rows["docNum"] ?>" data-toggle="modal" data-target="#reportDetalleModal"><?= $rows["docNum"] ?>
                                </a>
                            </td>
                        <?php else :  ?>
                            <td scope="row" data-value="<?= $rows["docNum"] ?>" style="text-align: left;"><?= $rows["docNum"] ?> <?= $rows['doc'] == "RECIBO" ? "  (#Fac ref:" . $rows['docRef'] . ")" : "" ?></td>
                        <?php endif;  ?>
                        <td scope="row" data-value="<?= $rows["fechaTime"] ?? $rows["fecha"] ?>" style="text-align: left;"><?= !empty($rows["fechaTime"]) ? date('d-m-Y h:i A', strtotime($rows["fechaTime"])) : $rows["fecha"] ?></td>
                        <td scope="row" data-value="<?= $rows["doc"] ?>" style="text-align: left;text-transform:capitalize;"><?= strtolower($rows["doc"]) ?></td>
                        <td scope="row" data-value="<?= $rows["tipoDoc"]  ?>" style="text-align: left;"><?= $rows["tipoDoc"] ?></td>
                        <td scope="row" data-value="<?= $rows["efectivo"] ?>" style="text-align: left;"><?= number_format($rows["efectivo"], 2, ".", ",") ?></td>
                        <td scope="row" data-value="<?= $rows["tarjeta"] ?>" style="text-align: left;"><?= number_format(($rows["tarjeta"] + $rows['multipago_total']), 2, ".", ",") ?></td>
                        <td scope="row" data-value="<?= $rows["n_tarjeta"] ?>" style="text-align: left;"><?= $rows["n_tarjeta"] . $extra_tarjetas ?></td>
                        <td scope="row" data-value="<?= $rows["transferencia"] ?>" style="text-align: left;"><?= number_format($rows["transferencia"], 2, ".", ",") ?></td>
                        <td scope="row" data-value="<?= $rows["sinpe"] ?>" style="text-align: left;"><?= number_format($rows["sinpe"], 2, ".", ",") ?></td>
                        <td scope="row" data-value="<?= $total ?>" style="text-align: left;"><?= number_format($total, 2, ".", ",") ?></td>

                    </tr>
                <?php endforeach; ?>
                <tr class="TrRow" style="background:#ddd !important">
                    <td colspan="4" scope="row" style="text-align: left;font-weight:600">Totales</td>
                    <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_efectivoRow, 2, ".", ",") ?> </td>
                    <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_tarjetaRow, 2, ".", ",") ?> </td>
                    <td scope="row" style="text-align: left;font-weight:600"></td>
                    <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_transferenciaRow, 2, ".", ",") ?> </td>
                    <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_sinpeRow, 2, ".", ",") ?> </td>
                    <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_diarioRow, 2, ".", ",") ?> </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot style="border: 1px solid black;">
            <tr class="TrRow btn-success" style="background:#aaa">
                <td scope="row" style="text-align: left;font-weight:600">Gran Total</td>
                <td scope="row" style="text-align: left;font-weight:600"></td>
                <td scope="row" style="text-align: left;font-weight:600"></td>
                <td scope="row" style="text-align: left;font-weight:600"></td>
                <!-- <td scope="row" style="text-align: left;font-weight:600"></td> -->
                <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_efectivo, 2, ".", ",") ?></td>
                <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_tarjeta, 2, ".", ",") ?></td>
                <td scope="row" style="text-align: left;font-weight:600"></td>
                <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_transferencia, 2, ".", ",") ?></td>
                <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_sinpe, 2, ".", ",") ?></td>
                <td scope="row" style="text-align: left;font-weight:600"><?= number_format($total_diario, 2, ".", ",") ?></td>
            </tr>
        </tfoot>
    </table>
</div>

<?php include_once(self::modal('modalReportDetalle')) ?>