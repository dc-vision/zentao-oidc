<?php
if (!class_exists('model')) {
    class model {
    }
}

require __DIR__ . '/../extension/custom/oidc/model.php';

$cases = array(
    array('request' => array('code' => 'abc'), 'expected' => true),
    array('request' => array('error' => 'access_denied'), 'expected' => true),
    array('request' => array('referer' => '/my.html'), 'expected' => false),
);

foreach ($cases as $case) {
    $actual = oidcModel::isCallbackRequest($case['request']);
    if ($actual !== $case['expected']) {
        fwrite(STDERR, "isCallbackRequest failed\n");
        exit(1);
    }
}

$cases = array(
    array('input' => 'http://47.111.10.95:8083/my.html?tab=1', 'expected' => '/my.html'),
    array('input' => '/my.html', 'expected' => '/my.html'),
    array('input' => '//evil.example/path', 'expected' => ''),
    array('input' => 'http://example.test//evil.example/path', 'expected' => ''),
    array('input' => '/\\evil.example/path', 'expected' => ''),
    array('input' => '/%2F%2Fevil.example/path', 'expected' => ''),
    array('input' => 'http://example.test/%5cevil.example/path', 'expected' => ''),
    array('input' => 'relative/path', 'expected' => ''),
    array('input' => 'javascript:alert(1)', 'expected' => ''),
    array('input' => "http://example.test/path\r\nLocation: http://evil.example", 'expected' => ''),
);

foreach ($cases as $case) {
    $actual = oidcModel::normalizeReturnPath($case['input']);
    if ($actual !== $case['expected']) {
        fwrite(STDERR, "normalizeReturnPath failed: " . var_export($case['input'], true) . "\n");
        exit(1);
    }
}

echo "redirect-uri tests passed\n";
