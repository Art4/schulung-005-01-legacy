<!doctype html>
<html lang="de">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= (new \Theater\Http\ViewHelpers())->h($title) ?> · Stadttheater</title>
<style>
    * { box-sizing: border-box }
    body { font: 1rem/1.5 system-ui, sans-serif; color: #242025; background: #f6f2ec; margin: 0 }
    header { background: #3c2029; color: white; padding: 1rem max(1.25rem, calc((100% - 1120px)/2)) }
    header strong { font: 1.5rem Georgia, serif }
    nav { display: flex; flex-wrap: wrap; gap: .35rem 1.25rem; margin-top: .5rem }
    header a { color: #faf3e9 }
    main { max-width: 1152px; padding: 1.25rem 1rem 3rem; margin: auto }
    h1, h2 { font-family: Georgia, serif; line-height: 1.15 }
    h1 { font-size: clamp(2rem,4vw,2.7rem); margin: .5rem 0 1rem }
    h2 { margin: 0 0 .75rem }
    a { color: #7d2340 }
    section { padding: 1rem; margin-top: 1rem; border: 1px solid #d6ccc2; background: #fffdfa }
    table { border-collapse: collapse; width: 100%; margin-top: .5rem }
    th, td { padding: .5rem; border-bottom: 1px solid #e1d8ce; text-align: left; vertical-align: top }
    form { margin: .4rem 0 }
    .inline { display: inline }
    input, select, button { font: inherit; max-width: 100% }
    input:not([type=checkbox]), select, button { padding: .28rem .4rem; border: 1px solid #a7989e; border-radius: .2rem }
    button { background: #eee2e5; color: #41202c; cursor: pointer }
    .grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,13rem),1fr)); gap: .65rem }
    .grid label:not(.check) { display: grid; gap: .15rem }
    .buttons { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .8rem }
    .notice { padding: .65rem 1rem; border-left: .3rem solid #a64c27; background: #f8e8d9 }
    small, .muted { color: #584e50 }
    .scroll { overflow-x: auto }
    @media print { header, form, .screen { display: none } body { background: white } }
</style>
</head>
<body>
<header><strong>Stadttheater · Probendisposition</strong>
<nav aria-label="Ansichten">
<?php foreach (['/brett' => 'Schwarzes Brett', '/disposition' => 'Disposition', '/besetzung' => 'Besetzung', '/raumplan' => 'Raumplan', '/aenderungen' => 'Änderungsprotokoll'] as $path => $name): ?>
<a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo($path, $day)) ?>"><?= (new \Theater\Http\ViewHelpers())->h($name) ?></a>
<?php endforeach; ?>
</nav></header>
<main><h1><?= (new \Theater\Http\ViewHelpers())->h($title) ?></h1><?= $html ?></main>
</body></html>
