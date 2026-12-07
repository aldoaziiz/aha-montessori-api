<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }

        html,
        body {
            margin: 0;
            padding: 0;
        }

        .photo-page {
            width: 184mm;
            height: 277mm;
            margin-left: 10mm;
            page-break-inside: avoid;
        }

        .photo-page + .photo-page {
            page-break-before: always;
        }

        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        td {
            width: 50%;
            height: 130mm;
            padding: 2mm;
            text-align: center;
            vertical-align: middle;
        }

        img {
            display: block;
            max-width: 90mm;
            max-height: 126mm;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    @foreach ($pages as $page)
        @php($cells = array_pad($page, 4, null))
        <div class="photo-page">
            <table>
                <tbody>
                    @for ($row = 0; $row < 2; $row++)
                        <tr>
                            @for ($column = 0; $column < 2; $column++)
                                @php($photo = $cells[($row * 2) + $column])
                                <td>
                                    @if ($photo)
                                        <img src="{{ $photo['data_uri'] }}" alt="">
                                    @endif
                                </td>
                            @endfor
                        </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    @endforeach
</body>
</html>
