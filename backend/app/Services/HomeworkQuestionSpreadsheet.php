<?php
namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * Bounded XLSX question-bank interchange without runtime Composer dependencies.
 * Only the named Questions sheet is imported; Examples and Instructions are ignored.
 */
class HomeworkQuestionSpreadsheet {
    public const LEGACY_HEADERS = [
        'category', 'tags', 'type', 'question',
        'option_1', 'option_2', 'option_3', 'option_4', 'option_5', 'option_6',
        'correct_option', 'points',
    ];
    public const HEADERS = [
        'category', 'tags', 'type', 'question',
        'option_1', 'option_2', 'option_3', 'option_4', 'option_5', 'option_6',
        'correct_option', 'points',
        'left_1', 'left_2', 'left_3', 'left_4', 'left_5', 'left_6', 'left_7', 'left_8',
        'right_1', 'right_2', 'right_3', 'right_4', 'right_5', 'right_6', 'right_7', 'right_8',
        'sentence_1', 'sentence_2', 'sentence_3', 'sentence_4',
        'sentence_5', 'sentence_6', 'sentence_7', 'sentence_8',
    ];
    public const ACADEMIC_HEADERS = ['country','certificate','grade','term','subject','topic'];
    public const MAX_QUESTIONS = 200;
    private const MAX_XML_BYTES = 6_000_000;
    private const MAX_ZIP_BYTES = 15_000_000;
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private function fail(string $message): never {
        throw ValidationException::withMessages(['file' => $message]);
    }

    /** Generate a clean downloadable XLSX with a blank import sheet and separate examples. */
    public function templateFile(bool $academic = false, ?string $bank = null): string {
        if (!class_exists(ZipArchive::class)) {
            $this->fail('PHP ZIP extension is required / إضافة PHP ZIP مطلوبة.');
        }
        $base = storage_path('app/private');
        if (!is_dir($base) && !mkdir($base, 0750, true) && !is_dir($base)) {
            $this->fail('The private storage folder is unavailable.');
        }
        $path = tempnam($base, 'schoolpdf-question-template-');
        if ($path === false) $this->fail('Cannot create Excel template.');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($path);
            $this->fail('Cannot create Excel template.');
        }

        $match = array_fill(0, count(self::HEADERS), '');
        $match[0] = 'Science'; $match[1] = 'Grade 7, Vocabulary';
        $match[2] = 'matching'; $match[3] = 'Match each formula with its compound';
        $match[11] = 4;
        $match[12] = 'H2O'; $match[13] = 'CO2'; $match[14] = 'NaCl';
        $match[20] = 'Water'; $match[21] = 'Carbon dioxide'; $match[22] = 'Sodium chloride';
        $order = array_fill(0, count(self::HEADERS), '');
        $order[0] = 'English'; $order[1] = 'Grade 7, Sequence';
        $order[2] = 'ordering'; $order[3] = 'Arrange the story in the correct order';
        $order[11] = 5;
        $order[28] = 'I woke up.'; $order[29] = 'I had breakfast.';
        $order[30] = 'I went to school.'; $order[31] = 'I returned home.';
        $sheets = [
            'Questions' => [self::HEADERS],
            'Examples' => [
                self::HEADERS,
                ['Science', 'Grade 7, Unit 2, Easy', 'mcq',
                 'Which of these is a compound?', 'Oxygen', 'Water', 'Iron', 'Hydrogen', '', '', 2, 2],
                ['العلوم', 'الصف السابع, الوحدة الثانية', 'true_false',
                 'الماء مادة نقية.', 'صح', 'خطأ', '', '', '', '', 1, 1],
                $match,
                $order,
            ],
            'Instructions' => [
                ['School PDF — ChatGPT-ready question bank sample (4 supported types)'],
                ['Enter questions in the Questions sheet ONLY. Keep row 1 unchanged. The Examples sheet is NEVER imported.'],
                ['type = mcq / true_false / matching / ordering (exact spelling, lowercase).'],
                ['MCQ: fill option_1...option_6 (2–6 consecutive choices). correct_option is the NUMBER 1–6.'],
                ['True/False: fill exactly option_1 and option_2, correct_option is 1 or 2.'],
                ['Matching (وصل عمودين): fill left_1...left_8 AND right_1...right_8.'],
                ['Each left_N must match right_N in the SAME row. Supply 2–8 pairs, without empty gaps.'],
                ['For matching, leave option_1...option_6 and correct_option blank. The app shuffles the right column automatically.'],
                ['Ordering (ترتيب الجمل): fill sentence_1...sentence_8 in the CORRECT order.'],
                ['Provide 2–8 sentences, without empty gaps. Leave options and correct_option blank.'],
                ['The app shuffles the sentences; the student must restore the teacher-entered correct sequence.'],
                ['category, type, question, points are required. points = whole number 1–100.'],
                ['tags are optional, comma-separated, max 8 tags of max 45 characters.'],
                ['Matching earns proportional credit per correct pair; ordering requires the entire sequence.'],
                ['No Excel formulas, macros, external links, duplicate items or invented answers.'],
                ['Teacher Dashboard > Question Bank > Upload > Preview > Confirm.'],
                ['Old 12-column templates still import MCQ/TrueFalse. Use THIS latest file for new question types.'],
                ['ChatGPT prompt / برومبت جاهز لشات جي بي تي:'],
                ['Using my attached worksheet and SchoolPDF-QuestionBank-Template.xlsx, fill ONLY the Questions worksheet.'],
                ['Preserve every column name and its position exactly; keep Examples and Instructions unchanged.'],
                ['For matching, put every correct left/right pair in corresponding left_N and right_N cells.'],
                ['For ordering, list 2–8 complete sentences in their correct sequence in sentence_1..sentence_8.'],
                ['For MCQ/TrueFalse enter options and the 1-based correct_option. Leave unrelated columns blank.'],
                ['Do NOT invent missing answers. Ask for clarification if any key or sequence is unclear.'],
                ['Preserve Arabic/English content from my source, output a valid .xlsx, no formulas or macros.'],
                ['الأسئلة تُرفع لحساب المدرس الحالي فقط، ولا تُنشر للطلاب تلقائيًا.'],
            ],
        ];

        if ($academic) {
            $header=array_merge(self::ACADEMIC_HEADERS,self::HEADERS);
            $sheets['Questions']=[$header];
            $sheets['Examples'][0]=$header;
            foreach(array_slice($sheets['Examples'],1,null,true) as $i=>$row){
                $sheets['Examples'][$i]=array_merge(['Kuwait','British','Grade 7','Term 1',$row[0],'Unit 2'],$row);
            }
            array_unshift($sheets['Instructions'],['Fill all six curriculum fields on every Questions row. Public imports create drafts. Teachers import into their own subjects.']);
        }
        $bankMarker = match ($bank) {
            'homework' => '<definedNames><definedName name="SchoolPDF_HomeworkBank">"homework"</definedName></definedNames>',
            'practice' => '<definedNames><definedName name="SchoolPDF_PracticeBank">"practice"</definedName></definedNames>',
            default => '',
        };
        $wbNS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $relNS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $list = [];
        $rels = [];
        $overrides = [];
        $index = 1;
        foreach ($sheets as $name => $rows) {
            $list[] = '<sheet name="'.$this->xml($name).'" sheetId="'.$index.'" r:id="rId'.$index.'"/>';
            $rels[] = '<Relationship Id="rId'.$index.'" Type="'.$relNS.'/worksheet" Target="worksheets/sheet'.$index.'.xml"/>';
            $overrides[] = '<Override PartName="/xl/worksheets/sheet'.$index.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$index.'.xml', $this->sheetXml($rows));
            $index++;
        }
        $rels[] = '<Relationship Id="rId4" Type="'.$relNS.'/styles" Target="styles.xml"/>';
        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="'.$wbNS.'" xmlns:r="'.$relNS.'"><sheets>'.implode('', $list).'</sheets>'.$bankMarker.'</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.implode('', $rels).'</Relationships>');
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$relNS.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.implode('', $overrides).'</Types>');
        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="'.$wbNS.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF163A66"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs></styleSheet>');
        if (!$zip->close()) {
            @unlink($path);
            $this->fail('Cannot finish Excel template.');
        }
        return $path;
    }

    private function xml(string $text): string {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
    private function columnName(int $zeroBased): string {
        $n = $zeroBased + 1; $name = '';
        while ($n > 0) {
            $n--;
            $name = chr(65 + $n % 26).$name;
            $n = intdiv($n, 26);
        }
        return $name;
    }

    private function sheetXml(array $rows): string {
        $output = [];
        foreach ($rows as $ri => $cells) {
            $contents = [];
            foreach ($cells as $ci => $value) {
                if ($value === null || $value === '') continue;
                $ref = $this->columnName($ci).($ri + 1);
                $style = $ri === 0 ? ' s="1"' : '';
                // Inline strings prevent Excel formula evaluation in examples.
                $contents[] = '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$this->xml((string) $value).'</t></is></c>';
            }
            $output[] = '<row r="'.($ri + 1).'"'.($ri === 0 ? ' ht="28" customHeight="1"' : '').'>'.implode('', $contents).'</row>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="'.self::NS.'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="3" width="22" customWidth="1"/><col min="4" max="4" width="65" customWidth="1"/><col min="5" max="10" width="29" customWidth="1"/><col min="11" max="12" width="19" customWidth="1"/><col min="13" max="36" width="29" customWidth="1"/></cols><sheetData>'.implode('', $output).'</sheetData></worksheet>';
    }

    private function xmlDocument(string $data): DOMDocument {
        if (!class_exists(DOMDocument::class) || stripos($data, '<!DOCTYPE') !== false ||
            stripos($data, '<!ENTITY') !== false) $this->fail('Unsafe or unsupported Excel XML.');
        $dom = new DOMDocument();
        if (!@$dom->loadXML($data, LIBXML_NONET | LIBXML_COMPACT)) {
            $this->fail('The Excel file contains invalid XML.');
        }
        return $dom;
    }
    private function part(ZipArchive $zip, string $name, bool $required = true): ?string {
        $stat = $zip->statName($name);
        if ($stat === false) {
            if ($required) $this->fail('Missing Excel workbook component: '.$name);
            return null;
        }
        if ($stat['size'] > self::MAX_XML_BYTES) $this->fail('Excel sheet exceeds the size limit.');
        $bytes = $zip->getFromName($name);
        if (!is_string($bytes)) $this->fail('Cannot read Excel workbook.');
        return $bytes;
    }

    /** @return array{records:array,errors:array,total:int} */
    public function parse(UploadedFile $file, ?string $bank = null): array {
        if (!class_exists(ZipArchive::class)) $this->fail('PHP ZIP extension is required.');
        if (strtolower($file->getClientOriginalExtension()) !== 'xlsx') {
            $this->fail('Upload an .xlsx file only / ارفع ملف Excel بصيغة xlsx فقط.');
        }
        if (!$file->isValid() || $file->getSize() > 3_000_000) {
            $this->fail('Invalid Excel upload or file exceeds 3 MB.');
        }
        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) $this->fail('Not a valid XLSX file.');
        try {
            if ($zip->numFiles > 120) $this->fail('Excel archive contains too many files.');
            $totalBytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                $name = $stat['name'] ?? '';
                if ($name === '' || str_contains($name, '\\') || str_starts_with($name, '/') ||
                    preg_match('#(^|/)\.\.(/|$)#', $name)) $this->fail('Unsafe XLSX archive entry.');
                $totalBytes += $stat['size'];
                if ($totalBytes > self::MAX_ZIP_BYTES) $this->fail('Expanded Excel file exceeds 15 MB.');
                if (preg_match('/\.(vba|bin|exe|php|js|vbs)$/i', $name) ||
                    str_starts_with($name, 'xl/externalLinks/')) {
                    $this->fail('Macros, embedded files and external links are not supported.');
                }
            }
            $workbook = $this->xmlDocument($this->part($zip, 'xl/workbook.xml'));
            $xp = new DOMXPath($workbook);
            $xp->registerNamespace('x', self::NS);
            // Legacy unmarked workbooks remain compatible; scoped templates cannot cross banks.
            $homework = $xp->query('//x:definedName[@name="SchoolPDF_HomeworkBank"]')->length > 0;
            $practice = $xp->query('//x:definedName[@name="SchoolPDF_PracticeBank"]')->length > 0;
            if (($homework && $practice) || ($bank === 'homework' && $practice) || ($bank === 'practice' && $homework)) {
                $this->fail('Wrong question bank template / هذا القالب يخص بنك أسئلة آخر.');
            }
            $sheetNodes = $xp->query('//x:sheets/x:sheet');
            $relId = null;
            foreach ($sheetNodes as $node) {
                if ($node->getAttribute('name') === 'Questions') {
                    $relId = $node->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                }
            }
            if (!$relId) $this->fail('Worksheet must be named Questions (as in the template).');
            $relationships = $this->xmlDocument($this->part($zip, 'xl/_rels/workbook.xml.rels'));
            $relXpath = new DOMXPath($relationships);
            $target = null;
            foreach ($relXpath->query('//*[local-name()="Relationship"]') as $node) {
                if ($node->getAttribute('Id') === $relId &&
                    str_ends_with($node->getAttribute('Type'), '/worksheet') &&
                    $node->getAttribute('TargetMode') !== 'External') {
                    $target = $node->getAttribute('Target');
                }
            }
            if ($target === null) $this->fail('Missing Questions worksheet relationship.');
            $target = ltrim($target, '/');
            if (str_starts_with($target, 'xl/')) $sheetPath = $target;
            else $sheetPath = 'xl/'.$target;
            if (!preg_match('#^xl/worksheets/[a-zA-Z0-9_.-]+\.xml$#', $sheetPath)) {
                $this->fail('Unexpected Excel worksheet location.');
            }

            $strings = [];
            $stringXml = $this->part($zip, 'xl/sharedStrings.xml', false);
            if ($stringXml !== null) {
                $doc = $this->xmlDocument($stringXml);
                $sx = new DOMXPath($doc);
                $sx->registerNamespace('x', self::NS);
                foreach ($sx->query('//x:sst/x:si') as $si) {
                    $value = '';
                    foreach ($sx->query('.//x:t', $si) as $node) $value .= $node->textContent;
                    $strings[] = $value;
                    if (count($strings) > 50000) $this->fail('Too many Excel shared strings.');
                }
            }

            $doc = $this->xmlDocument($this->part($zip, $sheetPath));
            $x = new DOMXPath($doc);
            $x->registerNamespace('x', self::NS);
            $rows = $x->query('//x:sheetData/x:row');
            if ($rows->length > self::MAX_QUESTIONS + 25) {
                $this->fail('Use a maximum of '.self::MAX_QUESTIONS.' questions per upload.');
            }
            $result = [];
            $errors = [];
            $total = 0;
            $seen = [];
            $header = null;
            $academic = false;
            $width=count(self::HEADERS)+count(self::ACADEMIC_HEADERS);
            foreach ($rows as $row) {
                $rowNo = (int) $row->getAttribute('r');
                if ($rowNo < 1 || $rowNo > 5000) $this->fail('Invalid Excel row number.');
                $cells = array_fill(0, $width, '');
                $extra = false;
                foreach ($x->query('./x:c', $row) as $cell) {
                    if ($x->query('./x:f', $cell)->length) {
                        $errors[] = ['row' => $rowNo, 'message' => 'Formulas are not permitted; paste values only.'];
                        $extra = true;
                        continue;
                    }
                    if (!preg_match('/^([A-Z]{1,3})[0-9]+$/', $cell->getAttribute('r'), $m)) {
                        $errors[] = ['row' => $rowNo, 'message' => 'Invalid Excel cell address.'];
                        $extra = true;
                        continue;
                    }
                    $column = 0;
                    foreach (str_split($m[1]) as $letter) $column = $column * 26 + ord($letter) - 64;
                    $value = '';
                    $type = $cell->getAttribute('t');
                    if ($type === 'inlineStr') {
                        foreach ($x->query('.//x:is//x:t', $cell) as $v) $value .= $v->textContent;
                    } else {
                        $v = $x->query('./x:v', $cell)->item(0);
                        $raw = $v?->textContent ?? '';
                        $value = $type === 's' ? ($strings[(int)$raw] ?? '') : $raw;
                    }
                    $value = trim($value);
                    if ($column > $width) {
                        if ($value !== '') $extra = true;
                    } else $cells[$column - 1] = $value;
                }
                if ($rowNo === 1) {
                    $header = array_map(fn($v) => strtolower(trim(ltrim($v, "\xEF\xBB\xBF"))), $cells);
                    $academic=$header===array_merge(self::ACADEMIC_HEADERS,self::HEADERS);
                    $legacyFull=array_pad(self::HEADERS,$width,'');
                    $legacyShort=array_pad(self::LEGACY_HEADERS,$width,'');
                    if ((!$academic && $header!==$legacyFull && $header!==$legacyShort) || $extra) {
                        $this->fail('Column headers differ from the template. Download the sample again.');
                    }
                    continue;
                }
                if (!array_filter($cells, fn($v) => $v !== '') && !$extra) continue;
                $total++;
                if ($total > self::MAX_QUESTIONS) $this->fail('Maximum 200 questions per upload.');
                if ($extra) {
                    $errors[] = ['row' => $rowNo, 'message' => 'Formula or unexpected extra cell(s) in this row.'];
                    continue;
                }
                if (!$header) $this->fail('The Questions sheet must start with the header row.');
                $metadata=[];
                if ($academic) {
                    try { $metadata=PublicPracticeTopics::normalize(array_combine(self::ACADEMIC_HEADERS,array_slice($cells,0,6))); }
                    catch (ValidationException $e) { $errors[]=['row'=>$rowNo,'message'=>'Fill all six curriculum fields (max 120 characters).'];continue; }
                    $cells=array_slice($cells,6);
                } else {
                    if (array_filter(array_slice($cells,count(self::HEADERS)),fn($v)=>$v!=='')) {
                        $errors[]=['row'=>$rowNo,'message'=>'Unexpected extra columns.'];continue;
                    }
                    $cells=array_slice($cells,0,count(self::HEADERS));
                }
                [$item, $rowErrors] = $this->validateRow($cells);
                if ($rowErrors) {
                    foreach ($rowErrors as $message) $errors[] = ['row' => $rowNo, 'message' => $message];
                    continue;
                }
                if ($metadata) $item['academic']=$metadata;
                $fingerprint = QuestionBankDuplicates::key($item['type'],$item['body']);
                if (isset($seen[$fingerprint])) {
                    $errors[] = ['row' => $rowNo, 'message' => 'Duplicate of row '.$seen[$fingerprint]];
                    continue;
                }
                $seen[$fingerprint] = $rowNo;
                $result[] = ['row' => $rowNo] + $item;
            }
            if (!$header) $this->fail('The Questions sheet has no header row.');
            if ($total === 0) $this->fail('The Questions sheet is empty. Add rows under the headers.');
            return ['records' => $result, 'errors' => array_slice($errors, 0, 60), 'total' => $total];
        } finally {
            $zip->close();
        }
    }

    private function validateRow(array $v): array {
        $errors = [];
        $category = trim($v[0]);
        $body = trim($v[3]);
        $type = strtolower(trim($v[2]));
        if ($category === '' || mb_strlen($category) > 120) $errors[] = 'category is required (max 120 chars).';
        if ($body === '' || mb_strlen($body) > 2000) $errors[] = 'question is required (max 2000 chars).';
        if (!in_array($type, HomeworkInteractiveQuestions::TYPES, true)) {
            $errors[] = 'type must be mcq, true_false, matching or ordering.';
        }
        if (mb_strlen($v[1]) > 300) $errors[] = 'tags must be at most 300 chars.';
        $tags = array_values(array_unique(array_filter(array_map('trim',
            explode(',', str_replace('،', ',', $v[1]))), fn($tag) => $tag !== '')));
        if (count($tags) > 8 || collect($tags)->contains(fn($tag) => mb_strlen($tag) > 45)) {
            $errors[] = 'Use up to 8 tags, each at most 45 chars.';
        }
        $points = filter_var($v[11], FILTER_VALIDATE_INT);
        if ($points === false || $points < 1 || $points > 100) {
            $errors[] = 'points must be a whole number from 1 to 100.';
        }
        if ($errors) return [null, $errors];
        $item = [
            'category' => $category, 'tags' => $tags, 'type' => $type,
            'body' => $body, 'points' => $points, 'answer_key' => null,
        ];

        if (in_array($type, ['matching', 'ordering'], true)) {
            if (count(array_filter(array_slice($v, 4, 7), fn($x) => $x !== '')) > 0) {
                $errors[] = 'For matching/ordering, leave option_1..option_6 and correct_option blank.';
            }
            $left = array_slice($v, 12, 8);
            $right = array_slice($v, 20, 8);
            $ordered = array_slice($v, 28, 8);
            if ($type === 'matching' && array_filter($ordered, fn($x) => $x !== '')) {
                $errors[] = 'For matching, leave all sentence_N columns blank.';
            }
            if ($type === 'ordering' && (array_filter($left, fn($x) => $x !== '') ||
                array_filter($right, fn($x) => $x !== ''))) {
                $errors[] = 'For ordering, leave all left_N and right_N columns blank.';
            }
            if ($errors) return [null, $errors];
            try {
                $q = HomeworkInteractiveQuestions::compose($type, [
                    'left_items' => $left,
                    'right_items' => $right,
                    'order_items' => $ordered,
                ]);
            } catch (ValidationException $exception) {
                return [null, array_values($exception->errors())[0] ?? ['Invalid interactive question.']];
            }
            return [array_merge($item, [
                'options' => json_decode($q['options'], true),
                'answer_key' => json_decode($q['answer_key'], true),
                'correct_index' => $q['correct_index'],
            ]), []];
        }

        if (array_filter(array_slice($v, 12), fn($x) => $x !== '')) {
            $errors[] = 'MCQ/TrueFalse must leave matching and ordering columns blank.';
        }
        $options = [];
        $foundBlank = false;
        for ($i = 4; $i < 10; $i++) {
            $value = $v[$i];
            if ($value === '') $foundBlank = true;
            else {
                if ($foundBlank) $errors[] = 'Do not leave a gap between options.';
                if (mb_strlen($value) > 400) $errors[] = 'Each option must be at most 400 chars.';
                $options[] = $value;
            }
        }
        if (count($options) < 2 || count($options) > 6) $errors[] = 'Provide 2–6 options.';
        if ($type === 'true_false' && count($options) !== 2) {
            $errors[] = 'true_false must have exactly 2 options.';
        }
        $correct = filter_var($v[10], FILTER_VALIDATE_INT);
        if ($correct === false || $correct < 1 || $correct > count($options)) {
            $errors[] = 'correct_option must be 1 through the number of filled options.';
        }
        if ($errors) return [null, $errors];
        return [$item + [
            'options' => $options,
            'correct_index' => $correct - 1,
        ], []];
    }
}
