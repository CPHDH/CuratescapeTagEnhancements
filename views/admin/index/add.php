<?php
echo head(['title' => __('Add Enhanced Tag'), 'bodyclass' => 'enhanced-tags enhanced-tags-add']);
?>

<?php echo flash(); ?>
<form method="post" action="" id="enhanced-tag-form">
    <?php echo $csrf; ?>
    <?php include 'form.php'; ?>
</form>

<?php echo foot(); ?>
