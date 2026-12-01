<?php
/**
 * @var string $message 描述
 */
?><!DOCTYPE html>
<html lang="<?= htmlspecialchars(locale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo $message; ?></title>
</head>
<body>
<h1><?= htmlspecialchars(lang('Success!'), ENT_QUOTES, 'UTF-8') ?></h1>
<h2><?php echo $message; ?></h2>
</body>
</html>
