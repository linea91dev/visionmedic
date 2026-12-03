<?php
    $this->load->helper('barcode');
    $product = $this->db->get_where('product', array(
        'product_id' => $product_id,
        'clinic_id' => $this->session->userdata('current_clinic')
    ))->row_array();
    $code = $product ? trim($product['code']) : '';
    $svg = $code !== '' ? code128_svg($code, 2, 90) : '';
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Código de barras</title>
    <style>
        body { margin: 24px; text-align: center; font-family: Arial, Helvetica, sans-serif; color: #111; }
        .nombre { font-size: 16px; margin-bottom: 12px; }
        .codigo { font-family: monospace; font-size: 16px; letter-spacing: 2px; margin-top: 6px; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body<?php echo $svg !== '' ? ' onload="window.print()"' : ''; ?>>
    <?php if (!$product): ?>
        <p>No se encontró el producto.</p>
    <?php elseif ($svg === ''): ?>
        <p>No se pudo generar el código de barras.</p>
    <?php else: ?>
        <div class="nombre"><?php echo htmlspecialchars($product['name']); ?></div>
        <?php echo $svg; ?>
        <div class="codigo"><?php echo htmlspecialchars($code); ?></div>
    <?php endif; ?>
</body>
</html>
