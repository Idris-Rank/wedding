<?php

defined('DS') or exit('No direct access.');

class Wedding_Guest_List
{
    const MAX_XML_BYTES = 4194304;
    const MAX_GUESTS = 2000;

    public static function read($path)
    {
        if (! class_exists('ZipArchive') || ! function_exists('simplexml_load_string')) {
            throw new InvalidArgumentException('Pemrosesan Excel memerlukan ekstensi PHP ZIP dan SimpleXML.');
        }

        $zip = new ZipArchive();
        if (true !== @$zip->open($path)) {
            throw new InvalidArgumentException('File Excel tidak dapat dibuka. Simpan ulang sebagai .xlsx.');
        }

        $sheet = static::read_xml($zip, static::first_sheet_path($zip), 'worksheet');
        $strings = [];
        if (false !== $zip->locateName('xl/sharedStrings.xml')) {
            $table = static::read_xml($zip, 'xl/sharedStrings.xml', 'sst');
            foreach (static::xml_children($table) as $item) {
                if ('si' === $item->getName()) {
                    $strings[] = static::rich_text($item);
                }
            }
        }

        $zip->close();
        return static::read_rows($sheet, $strings);
    }

    protected static function first_sheet_path(ZipArchive $zip)
    {
        $workbook = static::read_xml($zip, 'xl/workbook.xml', 'workbook');
        $relationships = static::read_xml($zip, 'xl/_rels/workbook.xml.rels', 'Relationships');
        $sheets = $workbook->xpath('./*[local-name()="sheets"]/*[local-name()="sheet"][1]');
        if ($sheets) {
            $id = $sheets[0]->xpath('./@*[local-name()="id"]');
            foreach (static::xml_children($relationships) as $relationship) {
                $attributes = $relationship->attributes();
                if (! $id || (string) $attributes['Id'] !== (string) $id[0]) {
                    continue;
                }

                $target = (string) $attributes['Target'];
                if ((string) $attributes['TargetMode'] !== 'External'
                    && substr((string) $attributes['Type'], -10) === '/worksheet'
                    && preg_match('#\A(?:/xl/)?(worksheets/[a-zA-Z0-9_.-]+\.xml)\z#', $target, $matches)) {
                    return 'xl/'.$matches[1];
                }
            }
        }

        throw new InvalidArgumentException('Lembar kerja pertama tidak dapat dibaca. Pindahkan daftar tamu ke lembar pertama.');
    }

    protected static function read_xml(ZipArchive $zip, $entry, $root)
    {
        $stat = $zip->statName($entry);
        if ($stat && $stat['size'] > static::MAX_XML_BYTES) {
            throw new InvalidArgumentException('Isi file Excel terlalu besar. Bagi daftar tamu menjadi beberapa file.');
        }

        $xml = $stat ? @$zip->getFromName($entry, static::MAX_XML_BYTES + 1) : false;
        if ($xml === false || strlen($xml) > static::MAX_XML_BYTES || strpos($xml, "\0") !== false
            || stripos($xml, '<!DOCTYPE') !== false) {
            throw new InvalidArgumentException('Isi file Excel tidak valid. Simpan ulang sebagai .xlsx.');
        }

        $document = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        if ($document === false || $document->getName() !== $root) {
            throw new InvalidArgumentException('Isi file Excel tidak valid. Simpan ulang sebagai .xlsx.');
        }

        return $document;
    }

    protected static function xml_children(SimpleXMLElement $element)
    {
        $namespaces = $element->getNamespaces();
        return $namespaces ? $element->children(reset($namespaces)) : $element->children();
    }

    protected static function read_rows(SimpleXMLElement $sheet, array $strings)
    {
        $sheet = static::xml_children($sheet);
        if (! isset($sheet->sheetData)) {
            throw new InvalidArgumentException('Lembar pertama kosong. Tambahkan kolom Nama dan No WA.');
        }

        $columns = [];
        $guests = [];
        $issues = [];
        $seen = [];
        $row_number = 0;
        $guest_count = 0;
        foreach ($sheet->sheetData->row as $row) {
            $row_attributes = $row->attributes();
            $row_number = isset($row_attributes['r']) ? (int) $row_attributes['r'] : $row_number + 1;
            $cells = [];
            foreach ($row->c as $cell) {
                if (preg_match('/\A([A-Z]+)[0-9]+\z/', (string) $cell->attributes()->r, $matches)
                    && (! $columns || in_array($matches[1], $columns, true))) {
                    $cells[$matches[1]] = trim(static::cell_text($cell, $strings));
                }
            }

            if (! array_filter($cells, 'strlen')) {
                continue;
            }

            if (! $columns) {
                $columns = static::header_columns($cells);
                continue;
            }

            if (++$guest_count > static::MAX_GUESTS) {
                throw new InvalidArgumentException('Maksimal 2.000 baris tamu per file. Bagi daftar tamu menjadi beberapa file.');
            }

            $name = isset($cells[$columns['name']]) ? $cells[$columns['name']] : '';
            $phone = static::normalize_phone(isset($cells[$columns['phone']]) ? $cells[$columns['phone']] : '');
            if (! preg_match('/\A[^\p{Cc}]{1,150}\z/u', $name)) {
                $issues[$row_number] = 'Nama kosong atau tidak valid. Gunakan maksimal 150 karakter.';
            } elseif ($phone === '') {
                $issues[$row_number] = 'Nomor WhatsApp kosong atau tidak valid.';
            } elseif (isset($seen[$phone][$name])) {
                $issues[$row_number] = 'Nama dan nomor sama dengan baris '.$seen[$phone][$name].'.';
            } else {
                $seen[$phone][$name] = $row_number;
                $guests[] = ['name' => $name, 'phone' => $phone];
            }
        }

        if (! $columns) {
            throw new InvalidArgumentException('Lembar pertama kosong. Tambahkan kolom Nama dan No WA.');
        }

        return [$guests, $issues];
    }

    protected static function header_columns(array $cells)
    {
        $aliases = [
            'name' => ['nama', 'namatamu', 'namalengkap', 'namaundangan', 'namapenerima', 'name'],
            'phone' => ['nowa', 'nomorwa', 'nowhatsapp', 'nomorwhatsapp', 'whatsapp', 'wa', 'nohp', 'nomorhp', 'notelepon', 'nomortelepon', 'phone'],
        ];

        $columns = [];
        foreach ($cells as $column => $title) {
            $title = preg_replace('/[^a-z]/', '', strtolower($title));
            foreach ($aliases as $field => $headers) {
                if (in_array($title, $headers, true)) {
                    if (isset($columns[$field])) {
                        throw new InvalidArgumentException('Gunakan satu kolom Nama dan satu kolom No WA pada lembar pertama.');
                    }
                    $columns[$field] = $column;
                }
            }
        }

        if (! isset($columns['name'], $columns['phone'])) {
            throw new InvalidArgumentException('Gunakan judul kolom Nama dan No WA pada baris pertama lembar pertama.');
        }

        return $columns;
    }

    protected static function cell_text(SimpleXMLElement $cell, array $strings)
    {
        $type = (string) $cell->attributes()->t;
        $value = (string) $cell->v;
        if ('inlineStr' === $type) {
            return static::rich_text($cell->is);
        }
        if ('s' === $type) {
            return isset($strings[$value]) ? $strings[$value] : '';
        }
        if ('' === $type || 'n' === $type) {
            if (preg_match('/\A[0-9]+(?:\.[0-9]+)?[Ee]\+?[0-9]{1,2}\z/', $value)) {
                $number = (float) $value;
                return $number < 1e15 && floor($number) === $number ? sprintf('%.0f', $number) : '';
            }

            return preg_replace('/\A([0-9]+)\.0+\z/', '$1', $value);
        }

        return 'str' === $type ? $value : '';
    }

    protected static function rich_text(SimpleXMLElement $element)
    {
        $text = (string) $element->t;
        foreach ($element->r as $run) {
            $text .= (string) $run->t;
        }

        return $text;
    }

    protected static function normalize_phone($value)
    {
        $phone = preg_replace('/[\h()\-]/u', '', $value);
        if (! preg_match('/\A\+?[0-9]+\z/', $phone)) {
            return '';
        }

        if ($phone[0] === '+') {
            $phone = substr($phone, 1);
        } elseif (strpos($phone, '00') === 0) {
            $phone = substr($phone, 2);
        } elseif ($phone[0] === '0') {
            $phone = '62'.substr($phone, 1);
        } elseif ($phone[0] === '8') {
            // Excel drops the initial zero from a numeric Indonesian mobile number.
            $phone = '62'.$phone;
        }

        return preg_match('/\A(?!620)[1-9][0-9]{7,14}\z/', $phone) ? $phone : '';
    }
}
