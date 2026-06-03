<?php
// language_helper.php

if (!isset($_SESSION)) session_start();

$lang = $_SESSION['language'] ?? 'en';
$currency = $_SESSION['currency'] ?? 'PKR';

// Translation function
function __($text) {
    global $lang;
    
    $translations = [
        'en' => [
            // Goals Module
            'Financial Goal Management' => 'Financial Goal Management',
            'Goal Title (e.g., Buy a Car)' => 'Goal Title (e.g., Buy a Car)',
            'Description (optional)' => 'Description (optional)',
            'Target Amount' => 'Target Amount',
            'Current Saved (optional)' => 'Current Saved (optional)',
            'Target Date' => 'Target Date',
            'Short-term Objective' => 'Short-term Objective',
            'Long-term Objective' => 'Long-term Objective',
            'High Priority' => 'High Priority',
            'Medium Priority' => 'Medium Priority',
            'Low Priority' => 'Low Priority',
            'Add Goal' => 'Add Goal',
            'Target' => 'Target',
            'Saved' => 'Saved',
            'Remaining' => 'Remaining',
            'Achieved' => 'Achieved',
            'In Progress' => 'In Progress',
            'Reminder due soon' => 'Reminder due soon',
            'Reminder missed!' => 'Reminder missed!',
            'No goals added yet.' => 'No goals added yet.',
            'Goal created successfully!' => 'Goal created successfully!',
            'Failed to save goal.' => 'Failed to save goal.',
            'Please fill required fields correctly.' => 'Please fill required fields correctly.',
            'Welcome' => 'Welcome',
            'Financial Goals' => 'Financial Goals',
        ],
        
        'ur' => [
            // Goals Module - Urdu Translations
            'Financial Goal Management' => 'مالی مقاصد کا انتظام',
            'Goal Title (e.g., Buy a Car)' => 'مقصد کا عنوان (مثلاً کار خریدنا)',
            'Description (optional)' => 'تفصیل (اختیاری)',
            'Target Amount' => 'ہدف رقم',
            'Current Saved (optional)' => 'موجودہ بچت (اختیاری)',
            'Target Date' => 'ہدف کی تاریخ',
            'Short-term Objective' => 'قلیل مدتی مقصد',
            'Long-term Objective' => 'طویل مدتی مقصد',
            'High Priority' => 'اعلیٰ ترجیح',
            'Medium Priority' => 'درمیانی ترجیح',
            'Low Priority' => 'کم ترجیح',
            'Add Goal' => 'مقصد شامل کریں',
            'Target' => 'ہدف',
            'Saved' => 'بچت شدہ',
            'Remaining' => 'باقی',
            'Achieved' => 'حاصل شدہ',
            'In Progress' => 'جاری ہے',
            'Reminder due soon' => 'یاد دہانی جلد واجب',
            'Reminder missed!' => 'یاد دہانی ضائع ہو گئی!',
            'No goals added yet.' => 'ابھی کوئی مقصد شامل نہیں کیا گیا۔',
            'Goal created successfully!' => 'مقصد کامیابی سے بنایا گیا!',
            'Failed to save goal.' => 'مقصد محفوظ کرنے میں ناکامی۔',
            'Please fill required fields correctly.' => 'براہ مہربانی درکار فیلڈز درست بھریں۔',
            'Welcome' => 'خوش آمدید',
            'Financial Goals' => 'مالی مقاصد',

            // Common translations (already had some, keeping consistent)
            'Dashboard' => 'ڈیش بورڈ',
            'Income & Expense' => 'آمدنی اور خرچ',
            'Budget Planner' => 'بجٹ پلانر',
            'Goals' => 'مقاصد',
            'Debts & Loans' => 'قرضے اور لون',
            'Investments' => 'سرمایہ کاری',
            'Spending Analysis' => 'اخراجات کا تجزیہ',
            'AI Finance Assistant' => 'اے آئی فنانس اسسٹنٹ',
            'Multi-Language' => 'کثیر اللسان',
            'Logout' => 'لاگ آؤٹ',
            'Welcome back' => 'خوش آمدید',
        ]
    ];

    return $translations[$lang][$text] ?? $text;
}

// Currency helper
function getCurrencySymbol() {
    global $currency;
    return $currency === 'USD' ? '$' : 'Rs.';
}

function formatMoney($amount) {
    global $currency;
    $symbol = getCurrencySymbol();
    $formatted = number_format((float)$amount, 2);
    return $currency === 'PKR' ? "$symbol $formatted" : "$symbol$formatted";
}
?>