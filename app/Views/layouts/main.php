<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title><?= esc($this->renderSection('title') ?: 'Gestionnaire de tâches') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style {csp-style-nonce}>
        body {
            background-color: #edf3ef;
            background-image: linear-gradient(135deg, rgba(33, 91, 75, 0.06) 1px, transparent 1px),
                linear-gradient(45deg, rgba(33, 91, 75, 0.04) 1px, transparent 1px);
            background-size: 34px 34px;
        }

        .auth-panel {
            max-width: 440px;
        }

        .auth-panel-wide {
            max-width: 480px;
        }

        .brand-mark {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border-radius: 7px;
            background: #215b4b;
            color: #fff;
            font-size: 18px;
            line-height: 1;
        }
    </style>
</head>
<body>
    <?= $this->renderSection('content') ?>
</body>
</html>