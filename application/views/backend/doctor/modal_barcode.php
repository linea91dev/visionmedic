<?php
    $this->load->helper('barcode');
    $product = $this->db->get_where('product', array(
        'product_id' => $param2,
        'clinic_id' => $this->session->userdata('current_clinic')
    ))->row_array();
    $role = $this->session->userdata('login_type') == 'staff' ? 'staff' : 'doctor';
    $code = $product ? trim($product['code']) : '';
    $svg = $code !== '' ? code128_svg($code) : '';
?>
<div class="modal-content animated fadeInDown">
    <div class="modal-header" style="background-color:#fff;">
        <h4 style="font-size:21px;color:#565b6b;font-family:'Poppins';"><span style="vertical-align:-3px">Código de barras</span></h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
    </div>
    <div class="modal-body" style="text-align:center;">
        <?php if (!$product): ?>
            <p>No se encontró el producto.</p>
        <?php elseif ($code === ''): ?>
            <p>Este producto no tiene código.</p>
        <?php elseif ($svg === ''): ?>
            <p>El código tiene caracteres que Code-128 no puede representar.</p>
        <?php else: ?>
            <div style="font-family:'Poppins',sans-serif;font-size:16px;margin-bottom:12px;"><?php echo htmlspecialchars($product['name']); ?></div>
            <div style="overflow-x:auto;"><?php echo $svg; ?></div>
            <div style="font-family:monospace;font-size:16px;letter-spacing:2px;margin-top:6px;"><?php echo htmlspecialchars($code); ?></div>
        <?php endif; ?>
    </div>
    <?php if ($svg !== ''): ?>
    <div class="modal-footer">
        <a class="button-confirm" target="_blank" href="<?php echo base_url().$role; ?>/inventory/barcode/<?php echo (int) $product['product_id']; ?>">Imprimir</a>
    </div>
    <?php endif; ?>
</div>
