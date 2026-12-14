<?php
    $cita = $this->db->get_where('appointment', array('appointment_id' => $appointment_id))->row();
    $patient = $cita ? $this->db->get_where('patient', array('patient_id' => $cita->patient_id))->row() : null;
    $oft = array();
    if ($cita) {
        $oft_row = $this->db->get_where('appointment_oftalmology', array('appointment_id' => $cita->appointment_id))->row_array();
        if (is_array($oft_row)) {
            $oft = $oft_row;
        }
    }
    $h = function($text) {
        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    };
    $v = function($key) use ($oft) {
        return isset($oft[$key]) ? trim((string) $oft[$key]) : '';
    };
    $txt = function($text) {
        $text = trim((string) $text);
        return $text === '' ? 'NR' : nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
    };
    $seg_txt = function($value, $default, $nota) {
        $labels = array('ok' => 'OK', 'diferido' => 'DIFERIDO', 'otro' => 'OTRO', 'profunda' => 'PROFUNDA', 'estrecha' => 'ESTRECHA');
        if ($value === '') {
            $value = $default;
        }
        $label = isset($labels[$value]) ? $labels[$value] : $value;
        if ($value === 'otro' && trim($nota) !== '') {
            $label .= ': '.$nota;
        }
        return htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    };
    $fondo_txt = function($raw) {
        if ($raw === '' || $raw === 'ok') return 'OK';
        if ($raw === 'diferido') return 'DIFERIDO';
        if ($raw === 'otro') return 'OTRO';
        return htmlspecialchars($raw, ENT_QUOTES, 'UTF-8');
    };
    $rx_line = function($esf, $cil, $eje, $add) {
        $esf = trim((string) $esf);
        $cil = trim((string) $cil);
        $eje = trim((string) $eje);
        $add = trim((string) $add);
        if ($esf === '' && $cil === '' && $eje === '' && $add === '') {
            return '—';
        }
        $line = ($esf !== '' ? $esf : '—').' - '.($cil !== '' ? $cil : '—').' X '.($eje !== '' ? $eje : '—');
        if ($add !== '') {
            $line .= ' + '.$add;
        }
        return htmlspecialchars($line, ENT_QUOTES, 'UTF-8');
    };
    $nombre = '';
    $edad = '';
    $tels = '';
    $doctor = '';
    $fecha = '';
    $refiere = '';
    $profesion = '';
    if ($cita && $patient) {
        $nombre = trim(preg_replace('/\s+/', ' ', $this->accounts_model->get_full_name('patient', $patient->patient_id)));
        $dob = $patient->date_of_birth;
        if ($dob != '') {
            $dob_age = $dob;
            if (preg_match('/^\d{4}-\d{2}-\d{2}/', $dob)) {
                $dob_age = date('d/m/Y', strtotime($dob));
            }
            if (substr_count($dob_age, '/') == 2) {
                try {
                    $edad = $this->accounts_model->get_age($dob_age);
                } catch (Exception $e) {
                    $edad = '';
                }
            }
        }
        $telefonos = array();
        if (trim($patient->phone) !== '') $telefonos[] = trim($patient->phone);
        if (isset($patient->phone_contact) && trim($patient->phone_contact) !== '') $telefonos[] = trim($patient->phone_contact);
        $tels = implode(' / ', $telefonos);
        $doctor = $this->accounts_model->gender($cita->doctor_id).' '.$this->accounts_model->short_name('admin', $cita->doctor_id);
        $fecha = $cita->date;
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $fecha)) {
            $fecha = date('d/m/Y', strtotime($fecha));
        }
        if (isset($cita->time) && trim($cita->time) !== '') {
            $fecha .= ' '.$cita->time;
        }
        $refiere = isset($patient->referred_by) ? trim($patient->referred_by) : '';
        $profesion = isset($patient->profession) ? trim($patient->profession) : '';
    }
    $ants = array('md' => array(), 'qx' => array(), 'alg' => array(), 'trx' => array(), 'fam' => array());
    if ($patient && $this->db->table_exists('patient_antecedent')) {
        $ant_rows = $this->db->order_by('antecedent_id', 'ASC')->get_where('patient_antecedent', array('patient_id' => $patient->patient_id))->result_array();
        foreach ($ant_rows as $ant_row) {
            if (isset($ants[$ant_row['type']])) {
                $ants[$ant_row['type']][] = $ant_row;
            }
        }
    }
    $ant_txt = function($rows) {
        $lines = array();
        foreach ($rows as $row) {
            $bits = array();
            if (trim($row['item']) !== '') $bits[] = $row['item'];
            if (trim($row['treatment']) !== '') $bits[] = 'Tx: '.$row['treatment'];
            if (trim($row['notes']) !== '') $bits[] = $row['notes'];
            if (count($bits)) $lines[] = implode(' — ', $bits);
        }
        if (count($lines) == 0) return 'NR';
        return nl2br(htmlspecialchars(implode("\n", $lines), ENT_QUOTES, 'UTF-8'));
    };
    $plan_dx = array();
    $plan_tx = array();
    if ($cita && $this->db->table_exists('appointment_plan_dx')) {
        $plan_dx = $this->db->order_by('dx_id', 'ASC')->get_where('appointment_plan_dx', array('appointment_id' => $cita->appointment_id))->result_array();
    }
    if ($cita && $this->db->table_exists('appointment_plan_tx')) {
        $plan_tx = $this->db->order_by('tx_id', 'ASC')->get_where('appointment_plan_tx', array('appointment_id' => $cita->appointment_id))->result_array();
    }
    $optotipos = array('n' => 'N', '2' => '2', 'casa' => 'Casa', 'e' => 'E');
    $lhs_rows = array(
        array('vias', 'VÍAS LAGRIMALES', 'ok'),
        array('parpados', 'PÁRPADOS Y PESTAÑAS', 'ok'),
        array('conjuntiva', 'CONJUNTIVA', 'ok'),
        array('esclera', 'ESCLERA', 'ok'),
        array('cornea', 'CÓRNEA', 'ok'),
        array('camara', 'CÁMARA ANTERIOR', 'profunda'),
        array('iris', 'IRIS', 'ok'),
        array('pupila', 'PUPILA', 'ok'),
        array('cristalino', 'CRISTALINO', 'ok'),
        array('gonioscopia', 'GONIOSCOPIA', 'ok')
    );
    $fondo_rows = array(
        array('oft_vitreo', 'VÍTREO'),
        array('oft_nervio_optico', 'NERVIO ÓPTICO'),
        array('oft_retina_p_post', 'RETINA P. POST.'),
        array('oft_retina_periferica', 'RETINA PERIFÉRICA')
    );
    $ref_blocks = array(
        array('Lensometría', 'lens'),
        array('Ref. objetiva', 'ro'),
        array('Ref. subjetiva', 'rs'),
        array('Ref. final', 'rf'),
        array('Ref. cicloplégica', 'rc')
    );
    $logo = base64_encode(file_get_contents(dirname(__FILE__).'/logo_vision.png'));
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Consulta</title>
    <style>
        @page { size: letter; margin: 0.45in; }
        html, body { margin: 0; padding: 0; background: #fff; color: #1a1a1a; font-family: Arial, Helvetica, sans-serif; font-size: 10px; }
        .pagina { max-width: 7.6in; margin: 0 auto; }
        .cabecera { display: table; width: 100%; border-bottom: 4px solid #207DC2; padding-bottom: 8px; margin-bottom: 10px; }
        .cabecera .izq, .cabecera .der { display: table-cell; vertical-align: middle; }
        .cabecera .der { text-align: right; width: 220px; }
        .cabecera h1 { margin: 0; font-size: 20px; letter-spacing: 1px; color: #207DC2; }
        .cabecera .linea { height: 3px; width: 120px; background: #129C4E; margin-top: 4px; }
        .logo { width: 200px; height: auto; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .meta td { border: none; padding: 2px 8px 2px 0; vertical-align: top; }
        .meta .lbl { color: #207DC2; font-weight: 700; width: 78px; }
        .bloque { margin: 0 0 8px 0; }
        .bloque h2 { font-size: 11px; margin: 10px 0 4px; padding: 3px 6px; color: #fff; background: #207DC2; border-left: 5px solid #129C4E; }
        .bloque table { width: 100%; border-collapse: collapse; }
        .bloque td, .bloque th { border: 1px solid #c5d7e8; padding: 3px 5px; vertical-align: top; }
        .bloque th { text-align: left; font-weight: 700; color: #207DC2; background: #f3f9fd; }
        .eye { width: 36px; font-weight: bold; text-align: center; color: #129C4E; }
        @media print {
            html, body { background: #fff; }
        }
    </style>
</head>
<body onload="window.print()">
<?php if (!$cita || !$patient): ?>
    <p>No se encontró la cita.</p>
<?php else: ?>
    <div class="pagina">
    <div class="cabecera">
        <div class="izq">
            <h1>CONSULTA</h1>
            <div class="linea"></div>
        </div>
        <div class="der">
            <img class="logo" alt="Visión Medic" src="data:image/png;base64,<?php echo $logo; ?>">
        </div>
    </div>
    <table class="meta">
        <tr>
            <td class="lbl">FECHA</td><td><?php echo $h($fecha); ?></td>
            <td class="lbl">ID PAC.</td><td><?php echo $h($patient->patient_id); ?></td>
        </tr>
        <tr>
            <td class="lbl">NOMBRE</td><td colspan="3"><?php echo $h($nombre); ?></td>
        </tr>
        <tr>
            <td class="lbl">EDAD</td><td><?php echo $h($edad); ?></td>
            <td class="lbl">NO.</td><td><?php echo $h($cita->appointment_id); ?></td>
        </tr>
        <tr>
            <td class="lbl">TELS</td><td><?php echo $h($tels); ?></td>
            <td class="lbl">PROFESIÓN</td><td><?php echo $h($profesion); ?></td>
        </tr>
        <tr>
            <td class="lbl">MÉDICO</td><td><?php echo $h($doctor); ?></td>
            <td class="lbl">REFIERE</td><td><?php echo $h($refiere); ?></td>
        </tr>
    </table>

    <div class="bloque"><h2>MOTIVO DE CONSULTA</h2><?php echo $txt(isset($cita->comment) ? $cita->comment : ''); ?></div>
    <div class="bloque"><h2>HEA</h2><?php echo $txt(isset($cita->ef) ? $cita->ef : ''); ?></div>

    <div class="bloque"><h2>ANTECEDENTES</h2>
    <table>
        <tr><th style="width:50px;">MD</th><td><?php echo $ant_txt($ants['md']); ?></td></tr>
        <tr><th>QX</th><td><?php echo $ant_txt($ants['qx']); ?></td></tr>
        <tr><th>ALG</th><td><?php echo $ant_txt($ants['alg']); ?></td></tr>
        <tr><th>TRX</th><td><?php echo $ant_txt($ants['trx']); ?></td></tr>
        <tr><th>FAM</th><td><?php echo $ant_txt($ants['fam']); ?></td></tr>
    </table></div>

    <div class="bloque"><h2>AGUDEZA VISUAL</h2>
    <table>
        <tr>
            <th class="eye"></th>
            <th>AVL SC</th>
            <th>AVL CC</th>
            <th>AVC SC</th>
            <th>AVC CC</th>
            <th>AVL PH</th>
            <th>MEO</th>
            <th>PUPILAS</th>
        </tr>
        <?php foreach (array('od' => 'OD', 'os' => 'OS') as $eye => $eye_label): ?>
        <tr>
            <td class="eye"><?php echo $eye_label; ?></td>
            <td><?php echo $h($v('av_'.$eye.'_avl_sc')); ?></td>
            <td><?php echo $h($v('av_'.$eye.'_avl_cc')); ?></td>
            <td><?php echo $h($v('av_'.$eye.'_avc_sc')); ?></td>
            <td><?php echo $h($v('av_'.$eye.'_avc_cc')); ?></td>
            <td><?php echo $h($v('av_'.$eye.'_avl_ph')); ?></td>
            <td><?php echo $h($v($eye.'_meo')); ?></td>
            <td><?php echo $h($v($eye.'_pupilas')); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php if ($v('av_optotipo') !== '' || $v('av_notas') !== ''): ?>
    <div>
        <?php if ($v('av_optotipo') !== ''): ?>Optotipo: <?php echo $h(isset($optotipos[$v('av_optotipo')]) ? $optotipos[$v('av_optotipo')] : $v('av_optotipo')); ?><?php endif; ?>
        <?php if ($v('av_notas') !== ''): ?> <?php echo $h(strtoupper($v('av_notas_ojo'))); ?> <?php echo $h($v('av_notas')); ?><?php endif; ?>
    </div>
    <?php endif; ?>

    </div>
    <div class="bloque"><h2>TONOMETRÍA (MMHG)</h2>
    <table>
        <tr><th class="eye">OD</th><td><?php echo $h($v('od_pio')); ?></td><th class="eye">OS</th><td><?php echo $h($v('os_pio')); ?></td></tr>
    </table>

    </div>
    <div class="bloque"><h2>LÁMPARA DE HENDIDURA</h2>
    <table>
        <tr><th></th><th>OD</th><th>OS</th></tr>
        <?php foreach ($lhs_rows as $row): ?>
        <tr>
            <th><?php echo $row[1]; ?></th>
            <td><?php echo $seg_txt($v('seg_'.$row[0].'_od'), $row[2], $v('seg_'.$row[0].'_od_nota')); ?></td>
            <td><?php echo $seg_txt($v('seg_'.$row[0].'_os'), $row[2], $v('seg_'.$row[0].'_os_nota')); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    </div>
    <div class="bloque"><h2>FONDO DE OJO</h2>
    <table>
        <tr><th></th><th>OD</th><th>OS</th></tr>
        <?php foreach ($fondo_rows as $row): ?>
        <tr>
            <th><?php echo $row[1]; ?></th>
            <td><?php echo $fondo_txt($v($row[0].'_od')); ?></td>
            <td><?php echo $fondo_txt($v($row[0].'_os')); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    </div>
    <div class="bloque"><h2>REFRACCIÓN</h2>
    <table>
        <tr><th style="width:120px;"></th><th class="eye"></th><th>ESF - CIL X EJE + ADD</th></tr>
        <?php foreach ($ref_blocks as $block): ?>
        <?php foreach (array('od' => 'OD', 'os' => 'OS') as $eye => $eye_label): ?>
        <tr>
            <?php if ($eye == 'od'): ?><th rowspan="2"><?php echo $h($block[0]); ?></th><?php endif; ?>
            <td class="eye"><?php echo $eye_label; ?></td>
            <td><?php echo $rx_line($v($block[1].'_'.$eye.'_esf'), $v($block[1].'_'.$eye.'_cil'), $v($block[1].'_'.$eye.'_eje'), $v($block[1].'_'.$eye.'_add')); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endforeach; ?>
    </table>

    </div>
    <div class="bloque"><h2>QUERATOMETRÍA</h2>
    <table>
        <tr><th class="eye"></th><th>K1</th><th>EJE</th><th>K2</th><th>EJE</th><th>K PROM</th></tr>
        <?php foreach (array('od' => 'OD', 'os' => 'OS') as $eye => $eye_label): ?>
        <tr>
            <td class="eye"><?php echo $eye_label; ?></td>
            <td><?php echo $h($v('kera_'.$eye.'_k1')); ?></td>
            <td><?php echo $h($v('kera_'.$eye.'_k1_eje')); ?></td>
            <td><?php echo $h($v('kera_'.$eye.'_k2')); ?></td>
            <td><?php echo $h($v('kera_'.$eye.'_k2_eje')); ?></td>
            <td><?php echo $h($v('kera_'.$eye.'_kprom')); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    </div>
    <div class="bloque"><h2>AUTORREFRACTÓMETRO</h2>
    <table>
        <tr><th class="eye"></th><th>ESF - CIL X EJE</th></tr>
        <?php foreach (array('od' => 'OD', 'os' => 'OS') as $eye => $eye_label): ?>
        <tr>
            <td class="eye"><?php echo $eye_label; ?></td>
            <td><?php echo $rx_line($v('ar_'.$eye.'_esf'), $v('ar_'.$eye.'_cil'), $v('ar_'.$eye.'_eje'), ''); ?><?php if ($v('ar_'.$eye.'_nomarca') == '1') echo ' NO MARCA'; ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php if ($v('ar_od_dip') !== '' || $v('ar_notas') !== ''): ?>
    <div>
        <?php if ($v('ar_od_dip') !== ''): ?>DIP <?php echo $h($v('ar_od_dip')); ?><?php endif; ?>
        <?php if ($v('ar_notas') !== ''): ?> <?php echo $h(strtoupper($v('ar_notas_ojo'))); ?> <?php echo $h($v('ar_notas')); ?><?php endif; ?>
    </div>
    <?php endif; ?>

    </div>
    <div class="bloque"><h2>IMPRESIÓN CLÍNICA</h2>
    <?php
        $dx_lines = array();
        foreach ($plan_dx as $dx) {
            if (trim($dx['diagnosis']) !== '') $dx_lines[] = $dx['diagnosis'];
        }
    ?>
    <div><?php echo count($dx_lines) ? $h(implode('; ', $dx_lines)) : 'NR'; ?></div>

    </div>
    <div class="bloque"><h2>TRATAMIENTO</h2>
    <?php
        $tx_rows = array();
        foreach ($plan_tx as $tx) {
            if (trim($tx['nombre']) === '' && trim($tx['principio']) === '' && trim($tx['dosis']) === '') continue;
            $tx_rows[] = $tx;
        }
    ?>
    <?php if (count($tx_rows) == 0): ?>
    <div>NR</div>
    <?php else: ?>
    <table>
        <tr>
            <th>NOMBRE</th>
            <th>CANT.</th>
            <th>PRINCIPIO ACTIVO</th>
            <th>PRESENTACIÓN</th>
            <th>DOSIS</th>
            <th>FRECUENCIA</th>
            <th>APLICACIÓN</th>
            <th>DURACIÓN</th>
        </tr>
        <?php foreach ($tx_rows as $tx): ?>
        <tr>
            <td><?php echo $h($tx['nombre']); ?></td>
            <td><?php echo $h($tx['cantidad']); ?></td>
            <td><?php echo $h($tx['principio']); ?></td>
            <td><?php echo $h($tx['presentacion']); ?></td>
            <td><?php echo $h($tx['dosis']); ?></td>
            <td><?php echo $h($tx['frecuencia']); ?></td>
            <td><?php echo $h($tx['aplicacion']); ?></td>
            <td><?php echo $h($tx['duracion']); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
    </div>

    <?php if (isset($cita->doctor_comment) && trim($cita->doctor_comment) !== ''): ?>
    <div class="bloque"><h2>CONDUCTA</h2>
    <div><?php echo nl2br($h($cita->doctor_comment)); ?></div>
    </div>
    <?php endif; ?>

    <?php
        $lens_has = false;
        $lens_keys = array('rx_comentario', 'rx_dip', 'rx_final_od_esf', 'rx_final_od_cil', 'rx_final_od_eje', 'rx_final_os_esf', 'rx_final_os_cil', 'rx_final_os_eje', 'rx_add_od_esf', 'rx_add_os_esf');
        foreach ($lens_keys as $lens_key) {
            if ($v($lens_key) !== '') $lens_has = true;
        }
        $lc_has = false;
        $lc_keys = array('lc_comentario', 'lc_dip', 'lc_final_od_esf', 'lc_final_od_cil', 'lc_final_od_eje', 'lc_final_os_esf', 'lc_final_os_cil', 'lc_final_os_eje', 'lc_add_od_esf', 'lc_add_os_esf');
        foreach ($lc_keys as $lc_key) {
            if ($v($lc_key) !== '') $lc_has = true;
        }
    ?>
    <?php if ($lens_has): ?>
    <div class="bloque"><h2>RECETA DE LENTES</h2>
    <?php if ($v('rx_comentario') !== ''): ?><div><?php echo nl2br($h($v('rx_comentario'))); ?></div><?php endif; ?>
    <table>
        <tr><th></th><th class="eye"></th><th>ESFERA</th><th>CILINDRO</th><th>EJE</th><th>PRISMA</th><th>BASE</th></tr>
        <?php foreach (array('final' => 'FINAL', 'add' => 'ADICIÓN') as $group => $group_label): ?>
        <?php foreach (array('od' => 'OD', 'os' => 'OS') as $eye => $eye_label): ?>
        <tr>
            <?php if ($eye == 'od'): ?><th rowspan="2"><?php echo $group_label; ?></th><?php endif; ?>
            <td class="eye"><?php echo $eye_label; ?></td>
            <td><?php echo $h($v('rx_'.$group.'_'.$eye.'_esf')); ?></td>
            <td><?php echo $h($v('rx_'.$group.'_'.$eye.'_cil')); ?></td>
            <td><?php echo $h($v('rx_'.$group.'_'.$eye.'_eje')); ?></td>
            <td><?php echo $h($v('rx_'.$group.'_'.$eye.'_prisma')); ?></td>
            <td><?php echo $h($v('rx_'.$group.'_'.$eye.'_base')); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endforeach; ?>
    </table>
    <?php if ($v('rx_dip') !== ''): ?><div>DIP <?php echo $h($v('rx_dip')); ?></div><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($lc_has || $v('rx_contacto') !== ''): ?>
    <div class="bloque"><h2>RECETA DE LENTES DE CONTACTO</h2>
    <?php if ($v('lc_comentario') !== ''): ?><div><?php echo nl2br($h($v('lc_comentario'))); ?></div><?php endif; ?>
    <table>
        <tr><th></th><th class="eye"></th><th>ESFERA</th><th>CILINDRO</th><th>EJE</th><th>PRISMA</th><th>BASE</th></tr>
        <?php foreach (array('final' => 'FINAL', 'add' => 'ADICIÓN') as $group => $group_label): ?>
        <?php foreach (array('od' => 'OD', 'os' => 'OS') as $eye => $eye_label): ?>
        <tr>
            <?php if ($eye == 'od'): ?><th rowspan="2"><?php echo $group_label; ?></th><?php endif; ?>
            <td class="eye"><?php echo $eye_label; ?></td>
            <td><?php echo $h($v('lc_'.$group.'_'.$eye.'_esf')); ?></td>
            <td><?php echo $h($v('lc_'.$group.'_'.$eye.'_cil')); ?></td>
            <td><?php echo $h($v('lc_'.$group.'_'.$eye.'_eje')); ?></td>
            <td><?php echo $h($v('lc_'.$group.'_'.$eye.'_prisma')); ?></td>
            <td><?php echo $h($v('lc_'.$group.'_'.$eye.'_base')); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php endforeach; ?>
    </table>
    <?php if ($v('rx_contacto') !== ''): ?><div><?php echo $v('rx_contacto') == 'rigido' ? 'Rígido' : 'Escleral'; ?></div><?php endif; ?>
    </div>
    <?php endif; ?>
    </div>
<?php endif; ?>
</body>
</html>
