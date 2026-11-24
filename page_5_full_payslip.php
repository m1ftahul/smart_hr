<?php
// File: page_5_full_payslip.php

// 1. Include database connection file
require_once 'config.php'; // Use require_once

// =================================================================
// 2. Define Employee ID and Month (DYNAMICALLY from URL)
// =================================================================
// Use values from $_GET directly, NO need for real_escape_string anymore
$employee_id = $_GET['id'] ?? 'Aisyah001';
$month = $_GET['month'] ?? 'July 2025'; // Changed $bulan to $month

$payslip_data = null;
$error_message = "";

// 3. Create SQL Query USING PLACEHOLDER '?'
$sql_payslip = "SELECT * FROM payslip_records 
                WHERE employee_id = ? AND pay_period_month = ?";

// 4. Execute Prepared Statement
if ($stmt = $conn->prepare($sql_payslip)) {
    // Bind parameters 'ss' (string, string)
    $stmt->bind_param("ss", $employee_id, $month); // Use $month
    $stmt->execute();
    $result_payslip = $stmt->get_result();

    if ($result_payslip && $result_payslip->num_rows > 0) {
        $payslip_data = $result_payslip->fetch_assoc();
    } else {
        // If no data is found
        $error_message = "No payslip found for ID: " . htmlspecialchars($employee_id) . " in the month of " . htmlspecialchars($month); // Use $month and English text
    }

    $stmt->close();
} else {
    $error_message = "System error: Failed to prepare database query."; // English text
}

// Close database connection after completion
$conn->close();

// We start the HTML output here
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Monthly Salary Payslip</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        /* ======================================================= */
        /* CSS OPTIMIZATION FOR SINGLE PAGE FIT */
        /* ======================================================= */
        /* 1. Style Group for Print/html2pdf (These styles will be used when generating PDF) */
        .payslip-container {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
            /* Change original padding to save space in PDF */
            padding: 20px;
            /* Add smaller font size for PDF */
            font-size: 10pt;
        }

        /* Reduce header size and row padding */
        h1 {
            font-size: 18pt;
            /* Slightly smaller */
        }

        h2 {
            font-size: 14pt;
            /* Slightly smaller */
            margin-top: 10px;
            /* Reduce top margin */
            margin-bottom: 5px;
            /* Reduce bottom margin */
        }

        /* Reduce overall table padding */
        .summary-table th,
        .summary-table td,
        .contribution-table th,
        .contribution-table td {
            border: 1px solid #ddd;
            padding: 7px;
            /* Reduced from 10px to 7px */
            text-align: left;
        }

        /* Reduce 'Net Pay' size */
        .net-pay {
            font-size: 1.6em;
            /* Reduced from 2em to 1.6em */
            margin-top: 20px;
            /* Reduced from 30px to 20px */
            padding: 10px;
            /* Reduce padding */
            border: 2px solid #28a745;
            color: #28a745;
        }

        /* ======================================================= */
        /* END CSS OPTIMIZATION */
        /* ======================================================= */


        /* Additional CSS for Back Button */
        .back-button {
            display: inline-block;
            /* REMOVE original margin-bottom: 20px; */
            padding: 10px 15px;
            background-color: #6c757d;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .back-button:hover {
            background-color: #5a6268;
        }

        /* Maintain your other original styles */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f7f7f7;
        }

        /* REMOVE original .payslip-container here because it was modified above */
        /* ORIGINAL CODE:
        .payslip-container {
            max-width: 800px;
            margin: 20px auto;
            background: white;
            border: 1px solid #ccc;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        */

        h1 {
            text-align: center;
            color: #0056b3;
        }

        .header-info,
        .summary-table,
        .contribution-table {
            margin-bottom: 20px;
            width: 100%;
            border-collapse: collapse;
        }

        .header-info td {
            padding: 5px;
        }

        /* REMOVE original .summary-table th, td here because it was modified above */
        /* ORIGINAL CODE:
        .summary-table th,
        .summary-table td,
        .contribution-table th,
        .contribution-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        */

        .summary-table th {
            background-color: #f2f2f2;
        }

        .total-row td {
            font-weight: bold;
            background-color: #e6f7ff;
        }

        /* REMOVE original .net-pay here because it was modified above */
        /* ORIGINAL CODE:
        .net-pay {
            font-size: 2em;
            text-align: center;
            color: #28a745;
            margin-top: 30px;
            border: 2px solid #28a745;
            border-radius: 5px;
        }
        */

        .error {
            color: red;
            text-align: center;
            font-size: 1.2em;
        }

        /* Additional CSS for PDF Download Button */
        .pdf-button {
            /* Use the same CSS as the previous PHP answer */
            display: inline-block;
            margin-left: 10px;
            padding: 10px 15px;
            background-color: #dc3545;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            cursor: pointer;
            /* Important for buttons */
            transition: background-color 0.3s;
        }

        .pdf-button:hover {
            background-color: #c82333;
        }

        .payslip-actions {
            display: flex;
            justify-content: flex-start;
            align-items: center;
            /* Use margin-bottom here, NOT on .back-button */
            margin-bottom: 20px;
        }

        /* Ensure HR is right under the actions div */
        .payslip-container>hr {
            margin-top: 0;
        }
    </style>
</head>

<body>

    <div class="payslip-container" id="payslipContent">
        <div class="payslip-actions">
            <a href="payroll_history.php" class="back-button">← Back to Payslip History</a>

            <?php if (!$error_message): ?>
                <button id="downloadPdfButton" class="pdf-button">
                    <i class="fas fa-file-pdf"></i> Download PDF
                </button>
            <?php endif; ?>
        </div>
        <hr>

        <?php if ($error_message): ?>
            <p class="error"><?php echo $error_message; ?></p>
        <?php else: ?>

            <?php
            // We use the data fetched from the database
            $employee_name = $payslip_data['full_name'];
            $pay_month = $payslip_data['pay_period_month'];
            $pay_date = $payslip_data['pay_date'];
            $net_pay = $payslip_data['net_pay'];
            ?>

            <h1>Monthly Salary Payslip</h1>
            <table class="header-info">
                <tr>
                    <td style="width: 50%;"><strong>Employee Name:</strong> <?php echo htmlspecialchars($employee_name); ?></td>
                    <td><strong>Pay Month:</strong> <?php echo htmlspecialchars($pay_month); ?></td>
                </tr>
                <tr>
                    <td><strong>Employee ID:</strong> <?php echo htmlspecialchars($employee_id); ?></td>
                    <td><strong>Payment Date:</strong> <?php echo htmlspecialchars($pay_date); ?></td>
                </tr>
            </table>

            <h2>1. Earnings</h2>
            <table class="summary-table">
                <thead>
                    <tr>
                        <th style="width: 70%;">Description</th>
                        <th style="width: 30%; text-align: right;">Amount (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Basic Salary</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['basic_salary'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>Total Allowances</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['allowances_total'], 2); ?></td>
                    </tr>
                    <tr class="total-row">
                        <td>**TOTAL GROSS EARNINGS**</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['gross_pay'], 2); ?></td>
                    </tr>
                </tbody>
            </table>

            <h2>2. Employee Deductions</h2>
            <table class="summary-table">
                <thead>
                    <tr>
                        <th style="width: 70%;">Description</th>
                        <th style="width: 30%; text-align: right;">Amount (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>EPF (Employee Provident Fund - E)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['deduction_epf'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>SOCSO (Act 4)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['deduction_socso'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>EIS Employee (Act 800)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['deduction_eis'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>Schedular Tax Deduction (PCB)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['deduction_pcb'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>Other Deductions (Sports Club)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['deduction_club'], 2); ?></td>
                    </tr>
                    <tr class="total-row">
                        <td>**TOTAL DEDUCTIONS**</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['deductions_total'], 2); ?></td>
                    </tr>
                </tbody>
            </table>

            <h2>3. Employer Contributions</h2>
            <table class="contribution-table">
                <thead>
                    <tr>
                        <th style="width: 70%;">Description</th>
                        <th style="width: 30%; text-align: right;">Amount (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>EPF Employer (EPF_C)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['contrib_epf'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>SOCSO Employer (SOCSO_C)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['contrib_socso'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>EIS Employer (Act 800)</td>
                        <td style="text-align: right;"><?php echo number_format($payslip_data['contrib_eis'], 2); ?></td>
                    </tr>
                </tbody>
            </table>

            <div class="net-pay">
                NET PAY: RM <?php echo number_format($net_pay, 2); ?> </div>

        <?php endif; ?>
    </div>

    <script>
        document.getElementById('downloadPdfButton').addEventListener('click', function() {
            // ID given to your payslip div
            const element = document.getElementById('payslipContent');

            // Create a dynamic filename
            const employeeId = '<?php echo htmlspecialchars($employee_id); ?>';
            const payMonth = '<?php echo htmlspecialchars($month); ?>'.replace(/ /g, '_'); // Use $month (English variable)
            const filename = 'Payslip_' + employeeId + '_' + payMonth + '.pdf';

            // Configuration for html2pdf
            var opt = {
                margin: 10,
                filename: filename,
                image: {
                    type: 'jpeg',
                    quality: 0.98
                },
                html2canvas: {
                    scale: 2,
                    logging: true,
                    dpi: 192,
                    letterRendering: true
                },
                jsPDF: {
                    unit: 'mm',
                    format: 'a4',
                    orientation: 'portrait'
                }
            };

            // Remove 'back' and 'download' buttons before generating PDF
            // This is key: Hide unnecessary elements in the PDF
            const actions = element.querySelector('.payslip-actions');
            actions.style.display = 'none';

            // Call the html2pdf function
            html2pdf().set(opt).from(element).save().then(function() {
                // Show the buttons again after the process is complete
                actions.style.display = 'flex';
            });
        });
    </script>
</body>

</html>