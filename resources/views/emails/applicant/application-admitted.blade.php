<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Congratulations! You Have Been Admitted – UPLB Graduate School</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #F3AA2C;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .header-logo {
            max-height: 200px;
            width: auto;
            border-radius: 3px;
        }
        .content {
            background-color: #f9f9f9;
            padding: 30px;
            border-left: 1px solid #ddd;
            border-right: 1px solid #ddd;
        }
        .footer {
            background-color: #eee;
            padding: 15px;
            text-align: center;
            font-size: 0.9em;
            color: #666;
            border-radius: 0 0 5px 5px;
        }
        .button {
            display: inline-block;
            background-color: #014421;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin: 20px 0;
        }
        .note {
            font-size: 0.95em;
            color: #555;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ $message->embed($logoPath) }}" alt="UPLB GS Logo" class="header-logo">
        <div class="header-text">
            <h2>Congratulations!</h2>
        </div>
    </div>

    <div class="content">
        <p>Dear {{ $applicantName }},</p>

        <div class="congratulations">
            <strong style="font-size: 1.2em;">We are pleased to inform you that you have been admitted 
            to the <strong>{{ $programName }}</strong> program ({{ $termDisplay }})!</strong>
        </div>

        <p>
            Your registration adviser will be 
            @if($adviser && $adviserEmail)
                <strong><a href="mailto:{{ $adviserEmail }}">{{ $adviser }}</a></strong>
            @elseif($adviser)
                <strong>{{ $adviser }}</strong>
            @else
                <strong>To be assigned</strong>
            @endif
            .
        </p>

        <p>
            <strong>Please respond to this admission by the deadline:</strong><br>
            {{ $admissionDeadline ?? 'Check your portal for the deadline' }}
        </p>

        <div class="actions">
            <strong>Next Steps:</strong>
            <p>
                You may respond to your admission by choosing one of the following options:
            </p>
            <ul>
                <li><strong>Accept</strong> – Confirm your enrollment for this term</li>
                <li><strong>Defer</strong> – Request to defer your enrollment to a future term</li>
                <li><strong>Decline</strong> – Decline the admission offer</li>
            </ul>
            <p>
                Please log into your applicant portal to submit your response.
            </p>
            <p>
                <strong>Please respond to this admission by the deadline:</strong><br>
                {{ $admissionResponseDeadline ?? 'Check your portal for the deadline' }}
            </p>

            <p style="color: #a31a47; font-weight: bold; margin-top: 10px;">
                Please note that failure to respond by the admission response deadline will result in forfeiture of your admission offer.
            </p>
        </div>

        <p>
            Congratulations again on your admission! We look forward to welcoming you to the 
            University of the Philippines Los Baños.
        </p>

        <p>
            If you have any questions, please contact the Graduate School office at
            <a href="mailto:admissions.gs.uplb@up.edu.ph">admissions.gs.uplb@up.edu.ph</a>.
        </p>

        <p>
            Sincerely,<br>
            <strong>UPLB Graduate School</strong>
        </p>
    </div>

    <div class="footer">
        &copy; {{ date('Y') }} University of the Philippines Los Baños Graduate School.
        This is an automated message, please do not reply.
    </div>
</body>
</html>
