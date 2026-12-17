<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Decision – UPLB Graduate School</title>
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
            <h2>Application Decision</h2>
        </div>
    </div>

    <div class="content">
        <p>Dear {{ $applicantName }},</p>

        <div class="notice">
            <strong>We regret to inform you that your application for the 
            <strong>{{ $programName }}</strong> program ({{ $termDisplay }}) 
            has not been approved at this time.</strong>
        </div>

        <p>
            The Graduate Program Management Committee and the Dean have carefully reviewed your application. 
            While your profile was noteworthy, we were unable to offer you admission due to the competitive 
            nature of our program and limited available slots.
        </p>

        <p>
            We encourage you to consider reapplying in a future term. Please feel free to contact the 
            Graduate School office if you have any questions about the decision or would like feedback 
            on your application.
        </p>

        <p>
            Contact us at:
            <a href="mailto:admissions.gs.uplb@up.edu.ph">admissions.gs.uplb@up.edu.ph</a>
        </p>

        <p>
            We wish you the best in your future academic endeavors.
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
