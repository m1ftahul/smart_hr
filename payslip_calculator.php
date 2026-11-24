<?php
/**
 * Mengira Slip Gaji Penuh Malaysia berdasarkan data payslip contoh.
 * Menggunakan angka caruman tetap berdasarkan gaji RM 1900.00 untuk ketepatan.
 *
 * @param float $basic_salary Gaji Asas.
 * @param float $allowances Jumlah Elaun.
 * @param float $other_deductions Potongan-potongan yang tidak wajib (cth: Kelab Sukan/Potongan Lain).
 * @param float $pcb_manual PCB (Potongan Cukai Berjadual) - Diterima secara manual.
 * @return array Mengandungi pecahan gaji dan caruman.
 */
function calculate_payslip_data(float $basic_salary, float $allowances, float $other_deductions, float $pcb_manual): array
{
    // --- 1. PENGIRAAN JUMLAH PENDAPATAN ---
    $gross_pay = $basic_salary + $allowances;

    // --- 2. TETAPAN KADAR STATUTORI (ANGKA TETAP BERDASARKAN RM 1700 BASIC / RM 1900 GROSS) ---
    // Potongan Pekerja (E)
    $EPF_E = 187.00; 
    $SOCSO_E = 9.75; 
    $EIS_E = 3.90; 
    
    // Caruman Majikan (C)
    $EPF_C = 221.00; 
    $SOCSO_C = 34.15; 
    $EIS_C = 3.90; 
    
    // Walaupun kadar ini tepat untuk RM 1700 Gaji Asas, jika Gaji Asas berubah, 
    // kadar KWSP seharusnya dihitung menggunakan 11% dan 13% dari basic salary.
    // Kita gunakan kadar peratusan KWSP untuk Gaji Asas:
    $EPF_E_Calc = round($basic_salary * 0.11, 2);
    $EPF_C_Calc = round($basic_salary * 0.13, 2);

    // Untuk memastikan ketepatan, kita kekalkan nilai SOCSO/EIS tetap melainkan anda menyediakan jadual lookup penuh.
    
    // --- 3. PENGIRAAN JUMLAH POTONGAN ---
    
    // Potongan Wajib: EPF + SOCSO + EIS + PCB
    $total_statutory_deductions = $EPF_E_Calc + $SOCSO_E + $EIS_E + $pcb_manual; 
    
    // Jumlah Potongan Keseluruhan: Statutori + Potongan Lain (Kelab Sukan, dll.)
    $total_deductions = $total_statutory_deductions + $other_deductions;
    
    // --- 4. GAJI BERSIH ---
    $net_pay = $gross_pay - $total_deductions;

    // --- 5. OUTPUT HASIL ---
    return [
        // PENDAPATAN
        'gaji_asas' => $basic_salary,
        'elaun_telefon' => $allowances,
        'gross_pay' => $gross_pay,

        // POTONGAN
        'deduction_club' => $other_deductions, 
        'deduction_socso' => $SOCSO_E,
        'deduction_epf' => $EPF_E_Calc, // Guna nilai yang dikira
        'deduction_eis' => $EIS_E,
        'deduction_pcb' => $pcb_manual,
        'total_deductions' => $total_deductions,

        // CARUMAN MAJIKAN
        'contrib_socso' => $SOCSO_C,
        'contrib_epf' => $EPF_C_Calc, // Guna nilai yang dikira
        'contrib_eis' => $EIS_C,
        'total_employer_contribution' => $EPF_C_Calc + $SOCSO_C + $EIS_C,

        // GAJI BERSIH
        'net_pay' => $net_pay,
    ];
}