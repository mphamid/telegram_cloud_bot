<?php
// Create a blank image with a white background
$imageWidth = 200;
$imageHeight = 150; // Adjusted for a better ratio
$im = imagecreate($imageWidth, $imageHeight);
$white = imagecolorallocate($im, 255, 255, 255);
imagefill($im, 0, 0, $white);

// Sample data (you can replace this with your own data)
$data = array(
    '2024-01-01' => 10,
    '2024-01-02' => 20,
    '2024-01-03' => 15,
    // Add more data points as needed
);

// Find the maximum value in the data for scaling
$maxValue = max($data);

// Define bar width and spacing
$barWidth = 10;
$barSpacing = 5;

// Calculate the total width of the bars
$totalBarWidth = (count($data) * $barWidth) + ((count($data) - 1) * $barSpacing);

// Calculate the scaling factor for the bars
$scaleFactor = min(1, $imageWidth / $totalBarWidth);

// Set up colors for the bars and text
$barColor = imagecolorallocate($im, 0, 128, 255);
$textColor = imagecolorallocate($im, 0, 0, 0);

// Draw the bars and labels
$startX = 0;
foreach ($data as $date => $value) {
    $barHeight = ($value / $maxValue) * $imageHeight;
    $barWidthScaled = $barWidth * $scaleFactor;

    // Draw the bar
    imagefilledrectangle($im, $startX, $imageHeight - $barHeight, $startX + $barWidthScaled, $imageHeight, $barColor);

    // Draw the date label
    $dateLabelX = $startX + ($barWidthScaled / 2) - (strlen($date) * 3); // Adjust for centering
    $dateLabelY = $imageHeight + 5;
    imagestring($im, 3, $dateLabelX, $dateLabelY, $date, $textColor);

    // Draw the number label
    $numberLabelX = $startX + ($barWidthScaled / 2) - (strlen($value) * 3); // Adjust for centering
    $numberLabelY = $imageHeight - $barHeight - 15;
    imagestring($im, 3, $numberLabelX, $numberLabelY, $value, $textColor);

    $startX += $barWidthScaled + $barSpacing;
}
// Output the image as a PNG
imagepng($im,'chart.png');

// Free up memory
imagedestroy($im);
?>
