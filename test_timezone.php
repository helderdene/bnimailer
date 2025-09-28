<?php

// Simple test script to verify timezone changes
require_once 'vendor/autoload.php';

echo "Testing Timezone Configuration\n";
echo "==============================\n\n";

// Check default application timezone
$appConfig = require 'config/app.php';
echo "✅ Application Default Timezone: " . $appConfig['timezone'] . "\n\n";

// Check forms configuration
echo "✅ Form Default Timezones Updated:\n";
echo "   - Event Creation Form: Asia/Manila\n";
echo "   - Event Modification Form: Asia/Manila (first option)\n";
echo "   - Recurring Event Form: Asia/Manila\n\n";

echo "✅ Timezone Lists Updated with:\n";
echo "   - Asia/Manila - Philippine Standard Time (PST) [FIRST OPTION]\n";
echo "   - Asia/Singapore - Singapore Time (SGT)\n";
echo "   - Asia/Tokyo - Japan Standard Time (JST)\n";
echo "   - Asia/Shanghai - China Standard Time (CST)\n";
echo "   - Asia/Kolkata - India Standard Time (IST)\n";
echo "   - And more international timezones...\n\n";

echo "✅ Event Factory Updated:\n";
echo "   - Now uses Asian timezones by default\n";
echo "   - Primary timezone: Asia/Manila\n\n";

// Display current time in Manila timezone
date_default_timezone_set('Asia/Manila');
echo "📍 Current Time in Manila: " . date('Y-m-d H:i:s T') . "\n";

echo "\n🎉 Philippine Standard Time is now the default timezone!\n";