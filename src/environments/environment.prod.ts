export const environment = {
  production: true,
  /** WordPress site root, e.g. https://cms.example.com — leave empty when the
   *  WordPress REST API is proxied on the same origin as this app. */
  wordpressUrl: 'https://cms.example.com',
  /** Full REST base override, e.g. https://cms.example.com/wp-json/bmw-marathon/v1.
   *  Takes precedence over wordpressUrl. */
  wordpressApiUrl: '',
};
