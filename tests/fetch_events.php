<?php
$pages = ['aakriti.html', 'aarohan.html', 'aavinya.html', 'dhishan.html', 'airawat.html'];
foreach ($pages as $p) {
    $c = @file_get_contents('https://aavishkar27.vercel.app/' . $p);
    if ($c) {
        echo "========================================\n";
        echo "PAGE: $p\n";
        echo "========================================\n";
        
        // Extract cards or headings
        preg_match_all('/<h[1-4][^>]*>(.*?)<\/h[1-4]>/i', $c, $matches);
        foreach ($matches[1] as $heading) {
            $t = trim(strip_tags($heading));
            if ($t) echo " - Heading: $t\n";
        }
        
        // Look for fee and department patterns
        preg_match_all('/(₹\s*[0-9]+|Rs\.?\s*[0-9]+)/i', $c, $fees);
        if (!empty($fees[0])) {
            echo "   Fees mentioned: " . implode(', ', array_unique($fees[0])) . "\n";
        }
    }
}
