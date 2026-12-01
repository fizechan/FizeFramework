<?php
require_once dirname(__FILE__, 2) . "/common/interiors.php";
/**
 * @var Exception $exception
 */
?><!DOCTYPE html>
<html lang="<?= htmlspecialchars(locale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(lang('System error'), ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="robots" content="noindex,nofollow"/>
    <style>
        body {
            color: #333;
            font: 16px Consolas, "Liberation Mono", Courier, Verdana, "微软雅黑", serif;
            margin: 0;
            padding: 0 20px 20px;
        }

        h1 {
            margin: 10px 0 0;
            font-size: 28px;
            font-weight: 500;
            line-height: 32px;
        }

        h2 {
            color: #4288ce;
            font-weight: 400;
            padding: 6px 0;
            margin: 6px 0 0;
            font-size: 18px;
            border-bottom: 1px solid #eee;
        }

        h3 {
            margin: 12px;
            font-size: 16px;
            font-weight: bold;
        }

        abbr {
            cursor: help;
            text-decoration: underline;
            text-decoration-style: dotted;
        }

        a {
            color: #868686;
            cursor: pointer;
        }

        a:hover {
            text-decoration: underline;
        }

        .echo table {
            width: 100%;
        }

        .echo pre {
            padding: 16px;
            overflow: auto;
            font-size: 85%;
            line-height: 1.45;
            background-color: #f7f7f7;
            border: 0;
            border-radius: 3px;
        }

        .echo pre > pre {
            padding: 0;
            margin: 0;
        }

        .exception {
            margin-top: 20px;
        }

        .exception .message {
            padding: 12px;
            border: 1px solid #ddd;
            border-bottom: 0 none;
            line-height: 18px;
            font-size: 16px;
            border-top-left-radius: 4px;
            border-top-right-radius: 4px;
        }

        .exception .code {
            float: left;
            text-align: center;
            color: #fff;
            margin-right: 12px;
            padding: 16px;
            border-radius: 4px;
            background: #999;
        }

        .exception .source-code {
            padding: 6px;
            border: 1px solid #ddd;

            background: #f9f9f9;
            overflow-x: auto;

        }

        .exception .source-code pre {
            margin: 0;
        }

        .exception .source-code pre ol {
            margin: 0;
            color: #4288ce;
            display: inline-block;
            min-width: 100%;
            box-sizing: border-box;
            font-size: 14px;
            padding-left: <?php echo (isset($source) && !empty($source)) ? parse_padding($source) : 40;  ?>px;
        }

        .exception .source-code pre li {
            border-left: 1px solid #ddd;
            height: 18px;
            line-height: 18px;
        }

        .exception .source-code pre code {
            color: #333;
            height: 100%;
            display: inline-block;
            border-left: 1px solid #fff;
            font-size: 14px;
        }

        .exception .trace {
            padding: 6px;
            border: 1px solid #ddd;
            border-top: 0 none;
            line-height: 16px;
            font-size: 14px;
        }

        .exception .trace ol {
            margin: 12px;
        }

        .exception .trace ol li {
            padding: 2px 4px;
        }

        .exception div:last-child {
            border-bottom-left-radius: 4px;
            border-bottom-right-radius: 4px;
        }

        .exception-var table {
            width: 100%;
            margin: 12px 0;
            box-sizing: border-box;
            table-layout: fixed;
            word-wrap: break-word;
        }

        .exception-var table caption {
            text-align: left;
            font-size: 16px;
            font-weight: bold;
            padding: 6px 0;
        }

        .exception-var table caption small {
            font-weight: 300;
            display: inline-block;
            margin-left: 10px;
            color: #ccc;
        }

        .exception-var table tbody {
            font-size: 13px;
        }

        .exception-var table td {
            padding: 0 6px;
            vertical-align: top;
            word-break: break-all;
        }

        .exception-var table td:first-child {
            width: 28%;
            font-weight: bold;
            white-space: nowrap;
        }

        .exception-var table td pre {
            margin: 0;
        }
    </style>
</head>
<body>
<div class="exception">
    <div class="message">

        <div class="info">
            <div>
                <h2>
                    [<?php echo $exception->getCode(); ?>]
                    <?php echo format_trace_html(lang('{class} in {file}'), ['{class}' => parse_class(get_class($exception)), '{file}' => parse_file($exception->getFile(), $exception->getLine())]); ?></h2>
            </div>
            <div><h1><?php echo nl2br(htmlentities($exception->getMessage())); ?></h1></div>
        </div>

    </div>
    <div class="trace">
        <h2><?= htmlspecialchars(lang('Call Stack'), ENT_QUOTES, 'UTF-8') ?></h2>
        <ol>
            <li><?php echo format_trace_html(lang('in {file}'), ['{file}' => parse_file($exception->getFile(), $exception->getLine())]); ?></li>
            <?php foreach ($exception->getTrace() as $trace) { ?>
                <li>
                    <?php
                    if ($trace['function']) {
                        $call = (isset($trace['class']) ? parse_class($trace['class']) : '')
                            . htmlspecialchars(($trace['type'] ?? '') . $trace['function'], ENT_QUOTES, 'UTF-8')
                            . '(' . (isset($trace['args']) ? parse_args($trace['args']) : '') . ')';
                        echo format_trace_html(lang('at {call}'), ['{call}' => $call]);
                    }

                    if (isset($trace['file']) && isset($trace['line'])) {
                        echo ' ' . format_trace_html(lang('in {file}'), ['{file}' => parse_file($trace['file'], $trace['line'])]);
                    }
                    ?>
                </li>
            <?php } ?>
        </ol>
    </div>
</div>
</body>
</html>
