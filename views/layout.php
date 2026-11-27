<!DOCTYPE html>
<html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title><?= $title ?? 'Сайт' ?></title>
        <link rel="stylesheet" href="/../assets/css/style.css">
        <link rel="shortcut icon" href="#">
        <link rel="icon" type="image/png" href="/assets/image/logochenk.png">

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/codemirror.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/javascript/javascript.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.16/mode/php/php.min.js"></script>
        <style>
            .CodeMirror {
                height: 500px;
                font-size: 14px;
                border: 1px solid #ccc;
            }
        </style>
    </head>
    <body>
        <? include "components/header.php"; ?>

        <main>
            <?php include $contentTemplate; ?>
        </main>

        <? // include "footer.php"; ?>


        <? include "views/modals/auth.php"; ?>
        <? include "views/modals/register.php"; ?>
        <script type="module" src="/js/main.js"></script>
    </body>
</html>