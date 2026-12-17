<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referee Recommendation Request – UPLB Graduate School</title>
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
            <h2>Referee Recommendation Request</h2>
        </div>
    </div>

    <div class="content">
        <p>Greetings,</p>

        <p>
            You have been requested by <strong>{{ $applicantFullName }}</strong> to provide a letter of recommendation for their application
            to the <strong>{{ $course }}</strong> program at the University of the Philippines Los Baños Graduate School.
        </p>

        <div class="deadline">
            <strong>Submission Deadline:</strong><br>
            Please submit your recommendation on or before <strong>{{ $expiration }}</strong>.
        </div>

        <p>
            To submit your recommendation, please visit the <a href="{{ $confirmationLink }}">submission portal</a> and complete the recommendation form.
        </p>

        <p>
            <strong>To decline as a referee:</strong><br>
            If you are unable to provide a recommendation, you can decline via the submission portal by answering "Decline".
        </p>

        <p>
            Thank you for your willingness to assist in this important process. Your recommendation will play a crucial role in {{ $applicantFirstName }}'s application.
        </p>

        <p>
            If you have questions, please contact the Graduate School office at
            <a href="mailto:admissions.gs.uplb@up.edu.ph">admissions.gs.uplb@up.edu.ph</a>.
        </p>

        <p>
            Sincerely,<br>
            <strong>UPLB Graduate School</strong>
        </p>
    </div>

    <div class="footer">
        <p>&copy; 2024 University of the Philippines Los Baños Graduate School. All rights reserved.</p>
    </div>
</body>
</html>