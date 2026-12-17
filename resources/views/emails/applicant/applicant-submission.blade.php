<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Submitted – UPLB Graduate School</title>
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

            <h2>Application Submitted Successfully</h2>
        </div>
    </div>

    <div class="content">
        <p>Dear {{ $applicantName }},</p>

        <p>
            Thank you for submitting your graduate school application for the
            <strong>{{ $programName }}</strong> program. Your application has been received and is now
            being processed.
        </p>

        <div class="details">
            <p><strong>Term:</strong><br> {{ $termDisplay }}</p>
            <p><strong>Submission Date:</strong><br> {{ $submittedAt }}</p>
        </div>

        <p>
            We have sent recommendation requests via email to the following referees:
        </p>

        <div class="referee-list">
            <ul>
                @foreach($referees as $referee)
                    <li>{{ $referee['name'] }} ({{ $referee['email'] }})</li>
                @endforeach
            </ul>
        </div>

        <p class="note">
            Please remind your referees to check their spam or junk folders if they do not see the email
            in their inbox. The recommendation links will expire after
            <strong>{{ $deadline ?? 'the program’s referral deadline' }}</strong>.
        </p>

        <p>
            You may track the status of your application and view submitted documents by logging into
            your applicant portal.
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
        &copy; {{ date('Y') }} University of the Philippines Los Baños Graduate School.<br>
        This is an automated message, please do not reply.
    </div>
</body>
</html>