<?php
/**
 * Bengali registration form generation (DOCX via WordprocessingML + print HTML).
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Forms {

	public BMW_Settings $settings;

	public function __construct( BMW_Settings $settings ) {
		$this->settings = $settings;
	}

	private function fields(): array {
		return array(
			'পূর্ণ নাম (Full Name)',
			'জন্ম তারিখ (Date of Birth)',
			'বয়স (Age)',
			'লিঙ্গ (Gender)',
			'রক্তের গ্রুপ (Blood Group)',
			'সরকারি পরিচয়পত্র নম্বর (Govt. ID No.)',
			'মোবাইল নম্বর / WhatsApp (Mobile)',
			'ইমেল (Email)',
			'জরুরি যোগাযোগের নাম (Emergency Contact)',
			'সম্পর্ক (Relationship)',
			'জরুরি যোগাযোগের নম্বর (Emergency Phone)',
			'বাসস্থানের ঠিকানা (Residential Address)',
			'রেস ক্যাটাগরি (Race Category)',
			'টি-শার্ট সাইজ (T-shirt Size): XS / S / M / L / XL / XXL',
			'আনুমানিক সমাপ্তি সময় (Estimated Finish Time)',
			'স্কুল / ক্লাব / সংস্থা (School / Club / Organization)',
			'চিকিৎসা সংক্রান্ত তথ্য (Medical Conditions)',
		);
	}

	public function docx(): string {
		$fields = $this->fields();
		$decl   = (string) $this->settings->get( 'form.declaration_bengali', '' );
		$consent = str_replace(
			'[ইভেন্টের নাম]',
			(string) $this->settings->get( 'event.event_name', 'MARATHON-2026' ),
			(string) $this->settings->get( 'form.guardian_consent_bengali', '' )
		);
		$title  = (string) $this->settings->get( 'event.event_name', 'MARATHON-2026' );
		$org    = (string) $this->settings->get( 'branding.organizer_name', 'BANKURA MORNING WALKERS GROUP' );

		$rows = '';
		foreach ( $fields as $f ) {
			$rows .= '<w:tr><w:tc><w:tcPr><w:tcW w:w="4200" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/></w:rPr><w:t xml:space="preserve">' . esc_html( $f ) . '</w:t></w:r></w:p></w:tc>'
				. '<w:tc><w:tcPr><w:tcW w:w="4200" w:type="dxa"/></w:tcPr><w:p/></w:tc></w:tr>';
		}
		$minor_rows = '';
		foreach ( array( 'অভিভাবকের নাম (Guardian Name)', 'সম্পর্ক (Relationship)', 'মোবাইল (Mobile)', 'অভিভাবকের পরিচয়পত্র নম্বর (Guardian ID)' ) as $f ) {
			$minor_rows .= '<w:tr><w:tc><w:tcPr><w:tcW w:w="4200" w:type="dxa"/></w:tcPr><w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/></w:rPr><w:t xml:space="preserve">' . esc_html( $f ) . '</w:t></w:r></w:p></w:tc>'
				. '<w:tc><w:tcPr><w:tcW w:w="4200" w:type="dxa"/></w:tcPr><w:p/></w:tc></w:tr>';
		}

		$document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
			. '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="40"/></w:rPr><w:t xml:space="preserve">' . esc_html( $title ) . '</w:t></w:r></w:p>'
			. '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:b/><w:sz w:val="26"/></w:rPr><w:t xml:space="preserve">' . esc_html( $org ) . '</w:t></w:r></w:p>'
			. '<w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/><w:b/><w:sz w:val="28"/></w:rPr><w:t xml:space="preserve">ম্যারাথন রেজিস্ট্রেশন ফর্ম / Marathon Registration Form</w:t></w:r></w:p>'
			. '<w:tbl><w:tblPr><w:tblW w:w="8400" w:type="dxa"/><w:tblBorders>'
			. '<w:top w:val="single" w:sz="4"/><w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/><w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/><w:insideV w:val="single" w:sz="4"/>'
			. '</w:tblBorders></w:tblPr>' . $rows . '</w:tbl>'
			. '<w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/><w:b/></w:rPr><w:t xml:space="preserve">১৮ বছরের কম বয়সীদের জন্য অভিভাবকের সম্মতি (Minor Consent — mandatory under 18)</w:t></w:r></w:p>'
			. '<w:tbl><w:tblPr><w:tblW w:w="8400" w:type="dxa"/><w:tblBorders>'
			. '<w:top w:val="single" w:sz="4"/><w:left w:val="single" w:sz="4"/><w:bottom w:val="single" w:sz="4"/><w:right w:val="single" w:sz="4"/><w:insideH w:val="single" w:sz="4"/><w:insideV w:val="single" w:sz="4"/>'
			. '</w:tblBorders></w:tblPr>' . $minor_rows . '</w:tbl>'
			. '<w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/></w:rPr><w:t xml:space="preserve">' . esc_html( $consent ) . '</w:t></w:r></w:p>'
			. '<w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/><w:b/></w:rPr><w:t xml:space="preserve">ঘোষণা (Declaration):</w:t></w:r></w:p>'
			. '<w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/></w:rPr><w:t xml:space="preserve">' . esc_html( $decl ) . '</w:t></w:r></w:p>'
			. '<w:p><w:r><w:rPr><w:rFonts w:ascii="Nirmala UI" w:hAnsi="Nirmala UI" w:cs="Nirmala UI"/></w:rPr><w:t xml:space="preserve">স্বাক্ষর (Signature): ______________________    তারিখ (Date): ____________</w:t></w:r></w:p>'
			. '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1000" w:right="1000" w:bottom="1000" w:left="1000"/></w:sectPr>'
			. '</w:body></w:document>';

		$types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
			. '</Types>';

		$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
			. '</Relationships>';

		if ( ! class_exists( 'ZipArchive' ) ) {
			return '';
		}
		$tmp = tempnam( get_temp_dir(), 'bmwform' );
		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::OVERWRITE ) ) {
			@unlink( $tmp );
			return '';
		}
		$zip->addFromString( '[Content_Types].xml', $types );
		$zip->addFromString( '_rels/.rels', $rels );
		$zip->addFromString( 'word/document.xml', $document );
		$zip->close();
		$content = (string) file_get_contents( $tmp );
		@unlink( $tmp );
		return $content;
	}

	public function render_html(): string {
		$fields  = $this->fields();
		$decl    = (string) $this->settings->get( 'form.declaration_bengali', '' );
		$consent = str_replace(
			'[ইভেন্টের নাম]',
			(string) $this->settings->get( 'event.event_name', 'MARATHON-2026' ),
			(string) $this->settings->get( 'form.guardian_consent_bengali', '' )
		);
		$title   = (string) $this->settings->get( 'event.event_name', 'MARATHON-2026' );
		$org     = (string) $this->settings->get( 'branding.organizer_name', '' );
		$event   = $this->settings->get( 'event', array() );

		ob_start();
		?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<title><?php echo esc_html( $title ); ?> — Registration Form</title>
<style>
  @page { size: A4; margin: 16mm; }
  body { font-family: 'Noto Sans Bengali','Nirmala UI',Arial,sans-serif; color: #101828; max-width: 800px; margin: 0 auto; }
  h1 { color: #e31e24; text-align: center; margin: 0; letter-spacing: 1px; }
  h2 { text-align: center; margin: 4px 0 0; font-size: 16px; }
  h3 { text-align: center; margin: 10px 0 4px; font-size: 15px; }
  table { width: 100%; border-collapse: collapse; }
  td { border: 1px solid #333; padding: 10px 8px; font-size: 13px; height: 20px; }
  .minor-note { font-weight: 700; margin-top: 18px; }
  .decl { font-size: 13px; line-height: 1.8; margin-top: 16px; }
  .sign { margin-top: 40px; display: flex; justify-content: space-between; font-size: 13px; }
  .btns { margin: 16px 0; display: flex; gap: 10px; }
  @media print { .btns { display: none; } }
  button { padding: 9px 18px; border: 0; border-radius: 999px; background: #e31e24; color: #fff; font-weight: 600; cursor: pointer; }
</style>
</head>
<body>
<div class="btns"><button onclick="window.print()">Print / Save as PDF</button></div>
<h1><?php echo esc_html( $title ); ?></h1>
<h2><?php echo esc_html( $org ); ?></h2>
<h3 class="bengali">ম্যারাথন রেজিস্ট্রেশন ফর্ম / Marathon Registration Form</h3>
<p style="text-align:center;font-size:12px;color:#475066">
  <?php echo esc_html( mysql2date( 'd M Y', (string) ( $event['event_date'] ?? '' ) ) ); ?> ·
  <?php echo esc_html( (string) ( $event['start_location'] ?? '' ) ); ?>
</p>
<table><tbody>
<?php foreach ( $fields as $f ) : ?>
  <tr><td style="width:45%"><?php echo esc_html( $f ); ?></td><td></td></tr>
<?php endforeach; ?>
</tbody></table>
<p class="minor-note">১৮ বছরের কম বয়সীদের জন্য অভিভাবকের সম্মতি (Minor Consent — mandatory under 18)</p>
<table><tbody>
<?php foreach ( array( 'অভিভাবকের নাম (Guardian Name)', 'সম্পর্ক (Relationship)', 'মোবাইল (Mobile)', 'অভিভাবকের পরিচয়পত্র নম্বর (Guardian ID)' ) as $f ) : ?>
  <tr><td style="width:45%"><?php echo esc_html( $f ); ?></td><td></td></tr>
<?php endforeach; ?>
</tbody></table>
<p class="decl"><?php echo esc_html( $consent ); ?></p>
<p class="decl"><strong>ঘোষণা (Declaration):</strong> <?php echo esc_html( $decl ); ?></p>
<div class="sign"><span>স্বাক্ষর (Signature): ______________________</span><span>তারিখ (Date): ____________</span></div>
</body>
</html>
		<?php
		return (string) ob_get_clean();
	}
}
