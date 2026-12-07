<?php
echo head(['title' => __('Edit Enhanced Tag'), 'bodyclass' => 'enhanced-tags enhanced-tags-edit']);
?>

<?php echo flash(); ?>
<form method="post" action="" id="enhanced-tag-form">
    <?php echo $csrf; ?>
    <?php include 'form.php'; ?>
</form>

<?php echo foot(); ?>
