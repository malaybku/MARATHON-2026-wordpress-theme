<?php
/**
 * Event settings storage (option-backed, event tables hold structured data).
 *
 * @package BMW_Marathon
 */

defined( 'ABSPATH' ) || exit;

class BMW_Settings {

	public const OPTION = 'bmw_marathon_settings';

	private ?array $cache = null;

	public static function defaults(): array {
		return array(
			'event'        => array(
				'event_name'         => 'MARATHON-2026',
				'event_year'         => 2026,
				'reporting_time'     => '05:00 AM',
				'start_time'         => '06:00 AM',
				'start_location'     => 'Bankura Zilla Parishad Auditorium',
				'finish_location'    => 'Bankura Zilla Parishad Auditorium',
				'minimum_age'        => 10,
				'registration_fee'   => 200,
			),
			'branding'     => array(
				'organizer_name' => 'BANKURA MORNING WALKERS GROUP',
				'tagline'        => 'Run for Fitness. Run for Unity. Run for Bankura.',
				'about_bengali'  => 'ব্যাংকুরার মাটি, প্রকৃতি ও মানুষের প্রাণশক্তিকে একসূত্রে বাঁধতে BANKURA MORNING WALKERS GROUP-এর উদ্যোগে আয়োজিত হচ্ছে MARATHON-2026। এই দৌড় শুধুমাত্র একটি প্রতিযোগিতা নয়, এটি সুস্থ জীবনযাপন, শৃঙ্খলা, ঐক্য এবং সামাজিক সম্প্রীতির এক অনন্য উদ্যোগ। আসুন, দৌড়ের মাধ্যমে গড়ে তুলি সুস্থ ও সচেতন সমাজ।',
				'logo_url'       => '',
				'hero_banner_url' => '',
			),
			'contact'      => array(
				'email'    => '',
				'phone'    => '',
				'whatsapp' => '',
				'address'  => 'Bankura, West Bengal, India',
			),
			'registration' => array(
				'online_enabled'         => true,
				'offline_form_enabled'   => true,
				'tshirt_sizes'           => array( 'XS', 'S', 'M', 'L', 'XL', 'XXL' ),
				'id_prefix'              => 'BMWM26',
				'bib_prefix'             => 'BMW',
				'bib_start_number'       => 1001,
				'is_provisional_route'   => true,
				'route_distance_km'      => 21.1,
			),
			'email'        => array(
				'notify_participant' => true,
				'notify_admin'       => true,
				'admin_email'        => '',
				'smtp_host'          => '',
				'smtp_port'          => 587,
				'smtp_user'          => '',
				'smtp_pass'          => '',
				'smtp_from_name'     => 'MARATHON-2026',
			),
			'security'     => array(
				'allowed_origins'         => '',
				'rate_limit_per_hour'     => 10,
				'auth_token_lifetime'     => 3600,
				'minimum_upload_interval' => 3,
			),
			'form'         => array(
				'official_form_attachment_id' => 0,
				'declaration_bengali'         => 'আমি এতদ্বারা ঘোষণা করছি যে আমি শারীরিকভাবে সুস্থ এবং এই দৌড়ে অংশগ্রহণের জন্য পর্যাপ্ত প্রশিক্ষণ নিয়েছি। দূরপাল্লার দৌড়ের সাথে যুক্ত ঝুঁকি সম্পর্কে আমি অবগত এবং ইভেন্ট চলাকালীন যেকোনো আঘাত, অসুস্থতা বা ক্ষতির সম্পূর্ণ দায়ভার স্বেচ্ছায় গ্রহণ করছি। আমি আয়োজক, স্পনসর ও স্বেচ্ছাসেবকদের সকল দায় থেকে অব্যাহতি দিচ্ছি, নিজ খরচে জরুরি চিকিৎসার অনুমতি দিচ্ছি এবং প্রচারমূলক কাজে আমার ছবি বা ভিডিও ব্যবহারের সম্মতি প্রদান করছি।',
				'guardian_consent_bengali'    => 'উপরোক্ত অপ্রাপ্তবয়স্কের পিতা/মাতা বা আইনগত অভিভাবক হিসেবে আমি তাকে [ইভেন্টের নাম]-এ অংশগ্রহণের পূর্ণ অনুমতি দিচ্ছি। আমি নিশ্চিত করছি যে সে ন্যূনতম বয়সের শর্ত পূরণ করে ও শারীরিকভাবে সুস্থ এবং তার অংশগ্রহণজনিত যেকোনো দাবি বা দায় থেকে আয়োজকদের মুক্ত রাখছি। (বিব সংগ্রহের সময় অপ্রাপ্তবয়স্কের বয়সের প্রমাণপত্র ও অভিভাবকের পরিচয়পত্রের প্রতিলিপি জমা দিন।)',
			),
		);
	}

	public static function seed_defaults(): void {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	public function get( string $key = '', $default = null ) {
		$all = $this->all();
		if ( '' === $key ) {
			return $all;
		}
		$segments = explode( '.', $key );
		$value    = $all;
		foreach ( $segments as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $default;
			}
			$value = $value[ $segment ];
		}
		return $value;
	}

	public function all(): array {
		if ( null === $this->cache ) {
			$saved       = (array) get_option( self::OPTION, array() );
			$this->cache = $this->merge( self::defaults(), $saved );
		}
		return $this->cache;
	}

	public function update( array $incoming ): array {
		$merged = $this->merge( $this->all(), $incoming );
		update_option( self::OPTION, $merged );
		$this->cache = $merged;
		return $merged;
	}

	private function merge( array $base, array $override ): array {
		foreach ( $override as $key => $value ) {
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) ) {
				$base[ $key ] = $this->merge( $base[ $key ], $value );
			} else {
				$base[ $key ] = $value;
			}
		}
		return $base;
	}
}
