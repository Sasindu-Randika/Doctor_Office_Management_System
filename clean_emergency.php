<?php
$file = 'C:\xampp\htdocs\doctor_office_management\admin\emergency.php';
$content = file_get_contents($file);

// Find the end of the first `<td>` for Doctor
$start_pattern = '/<\?php else: \?>\s*<span class="text-muted">Not assigned<\/span>\s*<\?php endif; \?>\s*<\/td>\s*<td>/s';

if (preg_match($start_pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
    $start_pos = $matches[0][1] + strlen($matches[0][0]);
    
    // Find the NEXT occurrence of the same start pattern which marks the start of the duplicated block's actual end
    $duplicate_end = strpos($content, '<?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>', $start_pos);
                                        
    if ($duplicate_end !== false) {
        $duplicate_end += strlen('<?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>');
        
        $new_content = substr($content, 0, $start_pos) . "\n" . substr($content, $duplicate_end);
        
        file_put_contents($file, $new_content);
        echo "Successfully cleaned up emergency.php!";
    } else {
        echo "Could not find end of duplicate block.";
    }
} else {
    echo "Could not find start pattern.";
}
