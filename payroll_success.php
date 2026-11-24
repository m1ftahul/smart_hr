<!DOCTYPE html>
<html lang="ms">

<head>
    <meta charset="UTF-8">
    <title>Kejayaan</title>
    <style>
        /* General Page Styling: 
    - Use a clean, professional font.
    - Light, soft background.
    - Center all content.
    */
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f7f9fc;
            /* Very light blue-gray background */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            text-align: center;
            color: #343a40;
            /* Dark text for readability */
        }

        /* Success Container: 
    - Card-like appearance.
    - Focus on the "success" green color.
    */
        .success-container {
            background: #ffffff;
            padding: 60px 40px;
            /* Ample padding */
            border-radius: 15px;
            /* Softer, rounder corners */
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            /* Subtle, deep shadow */
            max-width: 500px;
            width: 90%;
            border: 1px solid #e0e0e0;
            animation: fadeIn 0.8s ease-out;
            /* Add a smooth fade-in animation */
        }

        /* Animation for the success box */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Heading Style:
    - Emphasis on the success message.
    */
        h1 {
            color: #28a745;
            /* Bootstrap Success Green */
            font-size: 2.5em;
            margin-bottom: 25px;
            font-weight: 700;
            /* Subtle text shadow for a modern effect */
            text-shadow: 1px 1px 2px rgba(40, 167, 69, 0.1);
        }

        /* Paragraph Text:
    - Clear and informative.
    */
        p {
            font-size: 1.1em;
            line-height: 1.6;
            margin-bottom: 40px;
            /* Space before links */
            color: #495057;
        }

        /* Links/Buttons:
    - Make them look like action buttons.
    - Clear distinction between the two.
    */
        .link-container {
            display: flex;
            justify-content: center;
            gap: 20px;
            /* Space between links */
            margin-top: 20px;
        }

        a {
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 1em;
            transition: transform 0.2s ease, box-shadow 0.3s ease;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Style for 'Input Other Record' link - Primary Action (Go Back) */
        a:first-child {
            background-color: #6c757d;
            /* Soft Gray for secondary action */
            color: white;
        }

        a:first-child:hover {
            background-color: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(0, 0, 0, 0.15);
        }

        /* Style for 'View Payslip' link - Secondary Action (View Result) */
        a:last-child {
            background-color: #007bff;
            /* Primary Blue for main action */
            color: white;
        }

        a:last-child:hover {
            background-color: #0056b3;
            transform: translateY(-2px);
            box-shadow: 0 6px 10px rgba(0, 123, 255, 0.2);
        }

        /* Remove the divider for a cleaner button look */
        .divider {
            display: none;
        }
    </style>
</head>

<body>
    <div class="success-container">
        <?php $name = isset($_GET['name']) ? htmlspecialchars($_GET['name']) : 'Pekerja'; ?>
        <h1>✅ Payroll Data Successfully Saved!</h1>
        <p>Payroll records for **<?php echo $name; ?>** has been successfully entered into the database..</p>

        <div class="link-container">
            <a href="hr_payroll_form.html">Enter Other Payroll Records</a>
        </div>
    </div>
</body>

</html>