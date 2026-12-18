export const environment = {
  production: false,
  /** WordPress site root, e.g. https://marathon.example.com — leave empty when the
   *  WordPress REST API is proxied on the same origin as this app. */
  wordpressUrl: '',
  /** Full REST base override, e.g. https://marathon.example.com/wp-json/bmw-marathon/v1.
   *  Takes precedence over wordpressUrl. */
  wordpressApiUrl: '',
};
