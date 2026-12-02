<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Locator Slip</title>
    <style>
        @page { size: A4; margin: 12mm 14mm 28mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            color: #000;
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
        }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        .header td { border: 0; vertical-align: middle; text-align: center; }
        .seal { width: 72px; height: auto; }
        .republic { margin: 0; font-size: 11pt; line-height: 1.15; }
        .office { margin: 0; font-size: 10.5pt; line-height: 1.2; }
        .title {
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 8px 0 10px;
        }
        table.form { width: 100%; border-collapse: collapse; }
        table.form td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.form .label { width: 36%; font-weight: bold; }
        .note { display: block; font-weight: normal; font-size: 9pt; }
        .box { font-family: "DejaVu Sans", sans-serif; }
        .cert { margin: 12px 0 8px; font-size: 10.5pt; line-height: 1.35; }
        .sign { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .sign td { border: 0; vertical-align: bottom; padding: 0 8px 0 0; }
        .line { border-bottom: 1px solid #000; min-height: 18px; text-align: center; font-weight: bold; }
        .caption { font-size: 10pt; padding-top: 2px; }
        .blank { border-bottom: 1px solid #000; height: 18px; margin-top: 14px; }
        .page-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -18mm;
            height: 16mm;
        }
        .footer { width: 100%; border-collapse: collapse; border-top: 1px solid #bbb; }
        .footer td { border: 0; vertical-align: middle; padding-top: 2mm; }
        .footer img { height: 12mm; width: auto; margin-right: 1.5mm; }
        .footer-info { width: 46%; text-align: right; font-family: Arial, Helvetica, sans-serif; font-size: 8pt; line-height: 1.25; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                @if($seal)
                    <img class="seal" src="{{ $seal }}" alt="">
                @endif
                <p class="republic">Republic of the Philippines</p>
                <p class="republic"><strong>Department of Education</strong></p>
                <p class="office">REGION II – CAGAYAN VALLEY</p>
                <p class="office">SCHOOLS DIVISION OF THE CITY OF ILAGAN</p>
                <p class="office"><strong>ISABELA NATIONAL HIGH SCHOOL</strong></p>
                <p class="office">SAN VICENTE, CITY OF ILAGAN, ISABELA</p>
            </td>
        </tr>
    </table>

    <p class="title">LOCATOR SLIP</p>

    <table class="form">
        <tr>
            <td class="label">NAME</td>
            <td>{{ $name }}</td>
        </tr>
        <tr>
            <td class="label">Position/Designation</td>
            <td>{{ $position }}</td>
        </tr>
        <tr>
            <td class="label">Permanent Station</td>
            <td>{{ $station }}</td>
        </tr>
        <tr>
            <td class="label">Purpose of Travel<span class="note">(must be supported by attachments)</span></td>
            <td>{{ $purpose }}</td>
        </tr>
        <tr>
            <td class="label">Please Check</td>
            <td>
                <span class="box">{{ $officialBusiness ? '☑' : '☐' }}</span> Official Business
                &nbsp;&nbsp;&nbsp;
                <span class="box">{{ $officialBusiness ? '☐' : '☑' }}</span> Official Time
            </td>
        </tr>
        <tr>
            <td class="label">Date and Time</td>
            <td>{{ $dateTime }}</td>
        </tr>
        <tr>
            <td class="label">Destination</td>
            <td>{{ $destination }}</td>
        </tr>
        <tr>
            <td class="label">Signature of Requesting Employee</td>
            <td></td>
        </tr>
        <tr>
            <td class="label">Signature of {{ $schoolHeadTitle }}</td>
            <td>{{ $schoolHead }}</td>
        </tr>
    </table>

    <p class="cert"><strong>CERTIFICATION</strong></p>
    <p class="cert">To the concerned:</p>
    <p class="cert">This is to certify that the above-named DepEd official/personnel has visited or appeared in this Office/place for the purpose and during the date and time stated above.</p>

    <table class="sign">
        <tr>
            <td style="width: 55%;">
                <div class="line">&nbsp;</div>
                <div class="caption">Name and Signature</div>
            </td>
            <td style="width: 45%;">
                <div class="line">&nbsp;</div>
                <div class="caption">Position/Designation</div>
            </td>
        </tr>
    </table>
    <div class="blank"></div>
    <div class="caption">Office</div>

    <div class="page-footer">
    <table class="footer">
        <tr>
            <td>
                @foreach($footerImages as $image)
                    <img src="{{ $image }}" alt="">
                @endforeach
            </td>
            <td class="footer-info">
                Claravall St., San Vicente, City of Ilagan, Isabela<br>
                Telephone No.: (078) 624-1159<br>
                Isabela National High School – City of Ilagan<br>
                300542@deped.gov.ph
            </td>
        </tr>
    </table>
    </div>
</body>
</html>
