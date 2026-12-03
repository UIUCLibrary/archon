<?php
require_once 'packages/core/lib/archonobject.inc.php';

class TestArchonObject extends ArchonObject {
    public $logged = [];
    public function __construct() {
    }
    protected function logBBCodeIssue($message) {
        $this->logged[] = $message;
    }
};
$failures = 0;
$test_instance = new TestArchonObject();

$expectedTransforms =
    [
        "Italics" => ["[i]italic text[/i]" , "<emph render='italic'>italic text</emph>"],
        "Italics in sentence" => ["This is showing [i]italic text[/i] within a sentence." , "This is showing <emph render='italic'>italic text</emph> within a sentence."],
        "Bold" => ["[b]bold text[/b]" , "<emph render='bold'>bold text</emph>"],
        "Underline" =>["[u]underlined[/u]" , "<emph render='underline'>underlined</emph>"],
        "Superscript" =>["21[sup]st[/sup]" , "21<emph render='super'>st</emph>"],
        "Subscript" => ["CO[sub]2[/sub]" , "CO<emph render='sub'>2</emph>"],
        "Https url" => ["[url=http://example.com]Example[/url]", "<extref href='http:\/\/example.com'>Example</extref>"],
        "Http url" => ["[url=https://example.com]Example[/url]" , "<extref href='https:\/\/example.com'>Example</extref>"],
        "Url with &" => ["[url=http://example.com?param=value&other=othervalue]Example[/url]", "<extref href='http:\/\/example.com?param=value&amp;other=othervalue'>Example</extref>"],
        "Mailto url" => ["[url=mailto:test@example.com]Email Me[/url]", "<extref href='mailto:test@example.com'>Email Me</extref>"],
        "Email labeled link" =>["[email=test@example.com]Contact[/email]","<extref href='mailto:test@example.com'>Contact</extref>"],
        "Email plain link" =>["[email]test@example.com[/email]","<extref href='mailto:test@example.com'>test@example.com</extref>"],
        "Mail labeled link" =>["[mail=test@example.com]Write[/mail]", "<extref href='mailto:test@example.com'>Write</extref>"],
        "Mail plain link" =>["[mail]test@example.com[/mail]", "<extref href='mailto:test@example.com'>test@example.com</extref>"],
        "String that looks like BBCode but isn't" => ["[i]This is not italic[/b]", "[i]This is not italic[\/b]"],
        "Nested tags" => ["[b]Bold and [i]italic[/i] text[/b]", "<emph render='bold'>Bold and <emph render='italic'>italic</emph> text</emph>"],
        "Multiple tags" => ["[b]Bold[/b] and [i]italic[/i] and [u]underlined[/u]", "<emph render='bold'>Bold</emph> and <emph render='italic'>italic</emph> and <emph render='underline'>underlined</emph>"],
        "[i] with no closing tag" => ["[i]this is a footnote", "[i]this is a footnote"],
        "[B] that means box" => ["[B] this is a box", "[B] this is a box"],
        "[U] that is in a title" => ["Folder 18: \"The Flow of [U]\" by Kenneth Gaburo, 1974", "Folder 18: \\\"The Flow of [U]\\\" by Kenneth Gaburo, 1974"],
        "Already Escaped &" => ["[url=http://example.com?param=value&amp;other=othervalue]Example[/url]", "<extref href='http:\/\/example.com?param=value&amp;other=othervalue'>Example</extref>"],
    ];

echo("<p><b>bbcode to xml (revised)</b></p>");
foreach($expectedTransforms as $name => $test) {
    $in = $test[0];
    $out = $test_instance->bbcode_json_encode($in);
    $expected = '"'.$test[1].'"';
    $differences = strcmp($out, $expected);
    if($differences) {
        echo "Error: BBCode in $name did not convert correctly.\n<br>";
        echo "Input: " . $in . "\n<br>";
        echo "Expected: " . htmlentities($expected) . "\n<br>";
        echo "Output: " . htmlentities($out) . "\n\n<br><br>";
        $failures++;
    } else {
        echo "Success: BBCode $name converted correctly.\n<br>";
    }
}

echo("<p><b>bbcode to html (original)</b></p>");
foreach($expectedTransforms as $name => $test) {
    $in_html = $test[0];
    $out_html = $test_instance->bbcode_to_html_original(json_encode($in_html));
    $expected_html = '"'.$test[1].'"';
    $differences_html = strcmp($out_html, $expected_html);
    if($differences_html) {
        echo "Error: BBCode in $name did not convert correctly.\n<br>";
        echo "Input: " . $in_html . "\n<br>";
        echo "Expected: " . htmlentities($expected_html) . "\n<br>";
        echo "Output: " . htmlentities($out_html) . "\n\n<br><br>";
    } else {
        echo "Success: BBCode $name converted correctly.\n<br>";
    }
}

// Batch conversion: several records json-encoded together, as the API list templates do.
// BBCode must never pair across field or record boundaries.
function check_batch($test_instance, $name, $records, $expectedFields, $expectedLogs, &$failures) {
    $test_instance->logged = [];
    $out = $test_instance->bbcode_json_encode($records, 'CollectionContent');
    $decoded = json_decode($out, true);
    $errors = [];
    if(!is_array($decoded)) {
        $errors[] = "Output is not valid JSON: " . htmlentities($out);
    } else {
        foreach($expectedFields as $id => $fields) {
            foreach($fields as $field => $expected) {
                $actual = $decoded[$id][$field];
                if($actual !== $expected) {
                    $errors[] = "Record $id field $field: expected " . htmlentities($expected) . " got " . htmlentities($actual);
                }
            }
        }
    }
    $log = implode("\n", $test_instance->logged);
    foreach($expectedLogs as $fragment) {
        if(strpos($log, $fragment) === false) {
            $errors[] = "Expected log message containing " . htmlentities($fragment) . "; log was: " . htmlentities($log);
        }
    }
    if($errors) {
        echo "Error: $name\n<br>" . implode("\n<br>", $errors) . "\n\n<br><br>";
        $failures++;
    } else {
        echo "Success: $name\n<br>";
    }
}

echo("<p><b>bbcode to xml (batch of records)</b></p>");

// Harry Partch Estate Archive (collection 13453): unclosed [i] markers used to pair with
// [/i] in later records, leaving an unclosed <emph> in one folder and a stray </emph> in the next.
check_batch($test_instance, "Partch folders: literal [i] does not pair across records",
    [
        1 => ['ID' => '1', 'Title' => 'Folder 1', 'Description' => 'Score, performed at Tanglewood, [i] plus 13 pages'],
        2 => ['ID' => '2', 'Title' => 'Folder 2', 'Description' => 'Essay, reprinted in [i]Bitter Music[/i]'],
        3 => ['ID' => '3', 'Title' => 'Folder 3', 'Description' => 'Contents: p. [i], dedication; p. 1-20, text'],
        4 => ['ID' => '4', 'Title' => 'Folder 4', 'Description' => 'Program for [i]Delusion of the Fury[/i], 1969'],
    ],
    [
        1 => ['Description' => 'Score, performed at Tanglewood, [i] plus 13 pages'],
        2 => ['Description' => "Essay, reprinted in <emph render='italic'>Bitter Music</emph>"],
        3 => ['Description' => 'Contents: p. [i], dedication; p. 1-20, text'],
        4 => ['Description' => "Program for <emph render='italic'>Delusion of the Fury</emph>, 1969"],
    ],
    ["CollectionContent ID 1, field Description", "CollectionContent ID 3, field Description", "[i]"],
    $failures);

check_batch($test_instance, "Tags do not pair across fields of the same record, url/email stay in their field",
    [
        7 => ['ID' => '7', 'Title' => 'See [url=http://example.com', 'Description' => 'x]link[/url] and [email=a@b.org', 'Notes' => [['Content' => 'y]mail[/email] [b]bold[/b]']]],
    ],
    [
        7 => ['Title' => 'See [url=http://example.com', 'Description' => 'x]link[/url] and [email=a@b.org'],
    ],
    ["CollectionContent ID 7, field Title"],
    $failures);

check_batch($test_instance, "Nested tags and escaped quotes within a batch",
    [
        5 => ['ID' => '5', 'Description' => '[b]"Bold" and [i]italic[/i][/b] [url=https://example.com/?a=1&b=2]"x"[/url]'],
        6 => ['ID' => '6', 'Description' => 'CO[sub]2[/sub], 21[sup]st[/sup]'],
    ],
    [
        5 => ['Description' => "<emph render='bold'>\"Bold\" and <emph render='italic'>italic</emph></emph> <extref href='https://example.com/?a=1&amp;b=2'>\"x\"</extref>"],
        6 => ['Description' => "CO<emph render='sub'>2</emph>, 21<emph render='super'>st</emph>"],
    ],
    [],
    $failures);

// Malformed BBCode: overlapping tags would produce mis-nested markup, so the field is left as
// literal BBCode (no worse than the input) and the problem is logged with its location.
check_batch($test_instance, "Malformed (overlapping) BBCode falls back to literal text and is logged",
    [
        8 => ['ID' => '8', 'Description' => '[b]Bold [i]overlap[/b] text[/i]'],
        9 => ['ID' => '9', 'Description' => '[i]fine[/i]'],
    ],
    [
        8 => ['Description' => '[b]Bold [i]overlap[/b] text[/i]'],
        9 => ['Description' => "<emph render='italic'>fine</emph>"],
    ],
    ["malformed BBCode in CollectionContent ID 8, field Description", "tags overlap", "[b]Bold [i]overlap"],
    $failures);

check_batch($test_instance, "Pre-existing unbalanced markup falls back to literal text and is logged",
    [
        10 => ['ID' => '10', 'Description' => 'Stray </emph> then [b]bold[/b]'],
    ],
    [
        10 => ['Description' => 'Stray </emph> then [b]bold[/b]'],
    ],
    ["CollectionContent ID 10, field Description", "stray closing tag"],
    $failures);

// Unsupported links (footnote jump links, relative paths, ftp) keep only their text, and each
// removal is logged with the dropped href so it can be cleaned up by hand.
check_batch($test_instance, "Unsupported links keep their text and each removal is logged",
    [
        20 => ['ID' => '20', 'Description' => 'See note[url=#_ftn1][1][/url] in [i]Genesis of a Music[/i].'],
        21 => ['ID' => '21', 'UseRestrictions' => 'Contact [url=../ReproductionServices.htm]Reproduction Services[/url] or [url=../../index.php?p=digitallibrary/digitalcontent&id=5748]0004874.tiff[/url]'],
        22 => ['ID' => '22', 'Description' => 'Mirror at [url=ftp://ftp.example.org/pub]ftp site[/url]; also [url]www.example.org[/url]'],
        23 => ['ID' => '23', 'Description' => '[url=https://example.com]kept link[/url]'],
    ],
    [
        20 => ['Description' => "See note[1] in <emph render='italic'>Genesis of a Music</emph>."],
        21 => ['UseRestrictions' => 'Contact Reproduction Services or 0004874.tiff'],
        22 => ['Description' => 'Mirror at ftp site; also www.example.org'],
        23 => ['Description' => "<extref href='https://example.com'>kept link</extref>"],
    ],
    [
        'link removed (unsupported href "#_ftn1") in CollectionContent ID 20, field Description; kept text "[1]"',
        'link removed (unsupported href "../ReproductionServices.htm") in CollectionContent ID 21, field UseRestrictions; kept text "Reproduction Services"',
        'link removed (unsupported href "../../index.php?p=digitallibrary/digitalcontent&id=5748") in CollectionContent ID 21, field UseRestrictions; kept text "0004874.tiff"',
        'link removed (unsupported href "ftp://ftp.example.org/pub") in CollectionContent ID 22, field Description; kept text "ftp site"',
        'link removed (unsupported href "www.example.org") in CollectionContent ID 22, field Description; kept text "www.example.org"',
    ],
    $failures);
if(count($test_instance->logged) !== 5) {
    echo "Error: expected exactly 5 log lines (one per removed link, none for unmatched markers), got " . count($test_instance->logged) . ": " . htmlentities(implode("\n", $test_instance->logged)) . "\n<br>";
    $failures++;
}

echo "\n<p><b>" . ($failures ? "$failures test(s) FAILED" : "All revised/batch tests passed") . "</b></p>\n";
if(PHP_SAPI === 'cli') {
    exit($failures ? 1 : 0);
}
