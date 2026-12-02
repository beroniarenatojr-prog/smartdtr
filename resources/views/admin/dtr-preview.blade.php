<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $heading ?? 'View document' }} — {{ $title }}</title>
    <style>
        html, body { margin: 0; height: 100%; background: #e7eef5; font-family: Arial, sans-serif; }
        .bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 10px 16px;
            background: #0D47A1;
            color: #fff;
        }
        .bar p { margin: 0; font-size: 14px; }
        .bar button {
            border: 0;
            background: #fff;
            color: #0D47A1;
            font-weight: 700;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
        }
        iframe { width: 100%; height: calc(100% - 52px); border: 0; background: #fff; }
        @media print {
            .bar { display: none; }
            iframe { height: 100%; }
        }
    </style>
</head>
<body>
    <div class="bar">
        <p>{{ $heading ?? 'Civil Service Form No. 48' }} — {{ $title }}. Use Print to send this page to the printer.</p>
        <button type="button" onclick="document.getElementById('dtr-frame').contentWindow.print()">Print</button>
    </div>
    <iframe id="dtr-frame" title="DTR preview" src="{{ $fileUrl }}#toolbar=0&amp;navpanes=0"></iframe>
</body>
</html>
