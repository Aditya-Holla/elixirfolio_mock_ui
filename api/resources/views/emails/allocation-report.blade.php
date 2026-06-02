<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Allocation Report</title>
    <style>
        body {
            font-family: sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background-color: #f8f9fa;
            padding: 10px 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .content {
            background-color: #ffffff;
            padding: 20px;
            border: 1px solid #e9ecef;
            border-radius: 5px;
        }

        .footer {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            font-size: 12px;
            color: #6c757d;
        }
    </style>
</head>

<body>
    <div class="header">
        <h2>Allocation Report</h2>
    </div>

    <div class="content">
        <p>Hi {{ $userName }},</p>

        @if (!empty($entityNames))
            <p>Your allocation report for following {{ count($entityNames) > 1 ? 'entities' : 'entity' }} has been
                generated.
            </p>

            <div class="highlight">
                <ol style="margin: 0; padding-left: 20px;">
                    @foreach ($entityNames as $name)
                        <li><strong>{{ $name }}</strong></li>
                    @endforeach
                </ol>
            </div>
        @else
            <p>Your allocation report is attached.</p>
        @endif

        <p>Best regards,<br>
            MyStockDna Team</p>
    </div>

    <div class="footer">
        <p><strong>Disclaimer:</strong>
            myStockDNA operates as a publisher of investment models and is not a registered investment adviser. We
            provide impersonal, generic investment information for educational and informational purposes only and do
            not offer personalized investment advice, recommendations, or portfolio management services, consistent with
            the publisher exemption under applicable law. This page presents historical simulations and theoretical
            research examples. All outputs and examples are hypothetical and illustrative and do not represent actual
            trading, portfolio construction, or client performance. Performance results shown assume 0% advisory and
            trading fees by default, do not reflect execution, slippage, platform-specific charges, or account-specific
            considerations, and past performance is not indicative of future results. Read our full disclosure <a href="https://mystockdna.com/disclosure">here</a>.
        </p>

        <p>This is an automated email. Please do not reply to this message.</p>
    </div>
</body>

</html>