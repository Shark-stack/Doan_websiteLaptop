<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laptop FPT</title>

    <!-- Link CSS -->
    <link rel="stylesheet" href="CSS/header.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/body_top.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/footer.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/body_bot.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/lienhe.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="CSS/back_to_top.css?v=<?php echo time(); ?>">

    <!-- Link Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <?php require_once "php/echoHTML.php"; ?>
    <?php require_once "php/body_top.php"; ?>
    <?php require_once "php/products_data.php"?>
    <?php require_once "Config/database.php"; ?>

</head>
<body>
    <?php 
        addHeader($conn);
        addBody();
        addBody_Bot();
        addfooter();     
    ?>

    <!-- JS -->
    <script src="JS/back_to_top.js"></script>
    <script src="JS/product_search.js"></script>
    <script src="JS/product_detail.js"></script>
    <script src="JS/body_bot.js"></script>
    <script src="JS/user.js"></script>
    <script src="JS/products.js"></script>
    <script src="JS/dropdown.js"></script>
    <script src="JS/body_top.js"></script>
</body>
</html>
