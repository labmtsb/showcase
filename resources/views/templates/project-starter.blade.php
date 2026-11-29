<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0f172a">

    <title>{{ $projectName }}</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            background: #0f172a;
            color: #f8fafc;
        }

        .container {
            width: 100%;
            max-width: 680px;
            text-align: center;
        }

        .icon {
            width: 76px;
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 28px;
            border: 1px solid #334155;
            border-radius: 20px;
            background: #1e293b;
            font-size: 34px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            margin-bottom: 24px;
            border: 1px solid #166534;
            border-radius: 999px;
            background: #14532d33;
            color: #86efac;
            font-size: 12px;
            font-weight: 600;
        }

        .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #4ade80;
        }

        h1 {
            margin-bottom: 16px;
            font-size: clamp(28px, 6vw, 46px);
            font-weight: 800;
            letter-spacing: -1.5px;
        }

        .description {
            max-width: 480px;
            margin: 0 auto;
            color: #94a3b8;
            font-size: 15px;
            line-height: 1.8;
        }

        .project-name {
            display: inline-block;
            margin-top: 28px;
            padding: 12px 20px;
            border: 1px solid #334155;
            border-radius: 10px;
            background: #1e293b;
            color: #cbd5e1;
            font-size: 13px;
        }

        .footer {
            margin-top: 64px;
            color: #64748b;
            font-size: 12px;
        }

        @media (max-width: 480px) {
            .footer {
                margin-top: 44px;
            }
        }
    </style>
</head>

<body>

    <main class="container">

        <div class="icon">🚀</div>

        <div class="badge">
            <span class="dot"></span>
            PROJECT CREATED SUCCESSFULLY
        </div>

        <h1>Your project is ready!</h1>

        <p class="description">
            Congratulations! Your project has been created successfully.
            This is your starting point. Start building something amazing
            by editing this HTML file.
        </p>

        <div class="project-name">
            {{ $projectName }}
        </div>

        <div class="footer">
            Built with Showcase
        </div>

    </main>

</body>

</html>
