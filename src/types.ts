/**
 * TrackCommerce Pro - TypeScript Type Definitions
 */

export interface Product {
  id: string;
  name: string;
  price: number;
  category: string;
  image: string;
  description: string;
}

export interface CartItem {
  product: Product;
  quantity: number;
}

export interface Settings {
  gtmContainerId: string;
  ga4MeasurementId: string;
  metaPixelId: string;
  metaCapiToken: string;
  enableGtm: boolean;
  enableGa4: boolean;
  enablePixel: boolean;
  enableCapi: boolean;
  // New Advertising Integrations
  enableGads: boolean;
  gadsConversionId: string;
  gadsConversionLabel: string;
  // Google Consent Mode v2
  enableConsentMode: boolean;
  consentAdStorage: 'granted' | 'denied';
  consentAnalyticsStorage: 'granted' | 'denied';
  consentAdUserData: 'granted' | 'denied';
  consentAdPersonalization: 'granted' | 'denied';
}

export interface TelemetryLog {
  id: string;
  timestamp: string;
  event: string;
  eventId: string;
  source: 'Browser Tag' | 'Meta Conversions API' | 'GA4 Measurement Protocol' | 'GTM DataLayer';
  product: string;
  value: number;
  status: 'Success' | 'Failed';
  details: string;
}

export interface PluginFile {
  path: string;
  name: string;
  description: string;
  content: string;
}
