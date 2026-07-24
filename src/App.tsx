/**
 * @license
 * SPDX-License-Identifier: Apache-2.0
 */

import { useState, useEffect, useRef } from 'react';
import { 
  ShoppingBag, CheckCircle, Trash2, Code, Settings as SettingsIcon, Terminal, 
  Activity, Play, ShieldAlert, ArrowRight, Server, Globe, Download, Copy, Eye, Check, RefreshCw, HelpCircle, FileCode2, Heart, ExternalLink,
  TrendingUp, BarChart3, Compass, Users
} from 'lucide-react';
import { motion, AnimatePresence } from 'motion/react';
import { Product, CartItem, Settings, TelemetryLog } from './types';
import { pluginFiles } from './pluginCode';

const DEMO_PRODUCTS: Product[] = [
  {
    id: 'prod-apex-101',
    name: 'Apex Wireless Pro Headphones',
    price: 299.00,
    category: 'Electronics/Audio',
    image: 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=500&q=80',
    description: 'High-fidelity audio with active noise cancellation and 40-hour battery life.'
  },
  {
    id: 'prod-metro-202',
    name: 'Metropolis Roll-top Backpack',
    price: 149.00,
    category: 'Accessories/Travel',
    image: 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&q=80',
    description: 'Waterproof nylon construction with dynamic laptop sleeve and magnetic clasp.'
  },
  {
    id: 'prod-tactile-303',
    name: 'Tactile Mechanical Keyboard (V3)',
    price: 189.00,
    category: 'Electronics/Computers',
    image: 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=500&q=80',
    description: 'Lubed brown tactile switches, gasket mounted, with customizable RGB profiling.'
  },
  {
    id: 'prod-ultra-404',
    name: 'Ultrawide Curved Gaming Monitor',
    price: 599.00,
    category: 'Electronics/Monitors',
    image: 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?w=500&q=80',
    description: '34-inch screen featuring a 1500R curve, 144Hz refresh rate, and HDR400.'
  }
];

export default function App() {
  // Navigation
  const [activeTab, setActiveTab] = useState<'playground' | 'wp-admin' | 'code-explorer'>('playground');
  const [wpSubTab, setWpSubTab] = useState<'dashboard' | 'settings' | 'attribution'>('dashboard');
  
  // Settings Configuration
  const [settings, setSettings] = useState<Settings>({
    gtmContainerId: 'GTM-T5K8WPL',
    ga4MeasurementId: 'G-7YTR2V5W',
    metaPixelId: '109485721830219',
    metaCapiToken: 'EAAG10948_CAPI_ACCESS_TOKEN_PRO_SECURE',
    enableGtm: true,
    enableGa4: true,
    enablePixel: true,
    enableCapi: true,
    // Google Ads conversion tracking
    enableGads: true,
    gadsConversionId: 'AW-1122334455',
    gadsConversionLabel: 'p_8aCO2y9_Y',
    // Google Consent Mode v2
    enableConsentMode: true,
    consentAdStorage: 'granted',
    consentAnalyticsStorage: 'granted',
    consentAdUserData: 'granted',
    consentAdPersonalization: 'granted'
  });

  // Simulator State
  const [cart, setCart] = useState<CartItem[]>([]);
  const [isCheckingOut, setIsCheckingOut] = useState(false);
  const [selectedProduct, setSelectedProduct] = useState<Product | null>(DEMO_PRODUCTS[0]);

  // Advanced Attribution Simulator & Analytics States
  const [currentVisitorId, setCurrentVisitorId] = useState<string>('sess_' + Math.floor(100000 + Math.random() * 900000));
  const [trafficSource, setTrafficSource] = useState<string>('Direct');
  const [utmParams, setUtmParams] = useState({
    utm_source: '',
    utm_medium: '',
    utm_campaign: '',
    gclid: '',
    fbclid: ''
  });
  const [firstTouchSource, setFirstTouchSource] = useState<string>('Direct');
  const [lastTouchSource, setLastTouchSource] = useState<string>('Direct');
  const [currentJourneySteps, setCurrentJourneySteps] = useState<{ timestamp: string; label: string; description: string }[]>([
    { timestamp: new Date().toLocaleTimeString(), label: 'Visitor Discovered Website', description: 'Arrived on homepage via Direct traffic.' }
  ]);
  const [historicJourneys, setHistoricJourneys] = useState<{
    id: string;
    visitorId: string;
    firstTouch: string;
    lastTouch: string;
    steps: { timestamp: string; label: string; description: string }[];
    purchaseAmount?: number;
    campaign?: string;
  }[]>([
    {
      id: 'hjourney-1',
      visitorId: 'sess_abc123',
      firstTouch: 'Facebook Ads',
      lastTouch: 'Organic Search',
      purchaseAmount: 189.00,
      campaign: 'Summer Sale',
      steps: [
        { timestamp: '10:14:20 AM', label: 'Ad Click (First Touch)', description: 'Clicked Facebook campaign ad with fbclid payload.' },
        { timestamp: '10:14:22 AM', label: 'View Product Page', description: 'Viewed Apex Wireless Pro Headphones.' },
        { timestamp: '10:15:05 AM', label: 'Add To Cart', description: 'Added Headphones to cart.' },
        { timestamp: '11:22:11 AM', label: 'Return Visit (Last Touch)', description: 'Searched brand organically on Google Search.' },
        { timestamp: '11:24:00 AM', label: 'Place Order', description: 'Completed checkout payment. Order credited.' }
      ]
    },
    {
      id: 'hjourney-2',
      visitorId: 'sess_gads88',
      firstTouch: 'Google Ads',
      lastTouch: 'Google Ads',
      purchaseAmount: 599.00,
      campaign: 'Shoes Campaign',
      steps: [
        { timestamp: '02:30:11 PM', label: 'Google Paid Ad Click', description: 'Triggered search campaign click-through with gclid.' },
        { timestamp: '02:30:55 PM', label: 'View Product Page', description: 'Viewed Ultrawide Curved Monitor.' },
        { timestamp: '02:31:40 PM', label: 'Add To Cart', description: 'Added Curved Monitor to cart.' },
        { timestamp: '02:32:15 PM', label: 'Place Order', description: 'Converted directly on first session.' }
      ]
    }
  ]);

  const [sourceAnalytics, setSourceAnalytics] = useState<Record<string, any>>({
    'Direct': { visitors: 3200, views: 1800, addCart: 450, purchase: 90, revenue: 2000.00 },
    'Organic Search': { visitors: 5000, views: 3000, addCart: 600, purchase: 180, revenue: 8000.00 },
    'Facebook Ads': { visitors: 4000, views: 2500, addCart: 500, purchase: 100, revenue: 5000.00 },
    'Google Ads': { visitors: 2200, views: 1500, addCart: 350, purchase: 80, revenue: 4500.00 },
    'YouTube': { visitors: 1000, views: 500, addCart: 150, purchase: 50, revenue: 1500.00 },
    'TikTok': { visitors: 800, views: 400, addCart: 120, purchase: 40, revenue: 1200.00 }
  });

  const [productAnalytics, setProductAnalytics] = useState<Record<string, any>>({
    'prod-apex-101': { views: 5000, addCart: 800, purchase: 200 },
    'prod-metro-202': { views: 3000, addCart: 500, purchase: 120 },
    'prod-tactile-303': { views: 2500, addCart: 400, purchase: 90 },
    'prod-ultra-404': { views: 1500, addCart: 200, purchase: 50 }
  });
  
  // Helper to change traffic source simulation on the fly
  const simulateTrafficSource = (source: string) => {
    setTrafficSource(source);
    const newSessId = 'sess_' + Math.floor(100000 + Math.random() * 900000);
    setCurrentVisitorId(newSessId);
    setCart([]);
    
    let generatedUtms = {
      utm_source: '',
      utm_medium: '',
      utm_campaign: '',
      gclid: '',
      fbclid: ''
    };

    let sourceLabel = source;
    let description = '';

    if (source === 'Google Ads') {
      generatedUtms = {
        utm_source: 'google',
        utm_medium: 'cpc',
        utm_campaign: 'Shoes Campaign',
        gclid: 'gclid_google_ads_conversion_tracker_' + Math.floor(Math.random() * 100000),
        fbclid: ''
      };
      sourceLabel = 'Google Ads (Paid)';
      description = 'Landed via Google Search ad click (gclid enabled). First touch set to Google Ads.';
    } else if (source === 'Facebook Ads') {
      generatedUtms = {
        utm_source: 'facebook',
        utm_medium: 'cpc',
        utm_campaign: 'Summer Sale',
        gclid: '',
        fbclid: 'fbclid_meta_pixel_handshake_' + Math.floor(Math.random() * 100000)
      };
      sourceLabel = 'Facebook Ads (Paid)';
      description = 'Landed via Facebook Feed sponsor click (fbclid captured). First touch set to Facebook Ads.';
    } else if (source === 'Organic Search') {
      generatedUtms = {
        utm_source: 'google',
        utm_medium: 'organic',
        utm_campaign: 'seo_organic_search',
        gclid: '',
        fbclid: ''
      };
      sourceLabel = 'Organic Search';
      description = 'Referred organically from google.com search results page. First touch set to Organic Search.';
    } else if (source === 'YouTube') {
      generatedUtms = {
        utm_source: 'youtube',
        utm_medium: 'referral',
        utm_campaign: 'influencer_unboxing',
        gclid: '',
        fbclid: ''
      };
      sourceLabel = 'YouTube referral';
      description = 'Arrived from unboxing video referral link. First touch set to YouTube.';
    } else if (source === 'TikTok') {
      generatedUtms = {
        utm_source: 'tiktok',
        utm_medium: 'referral',
        utm_campaign: 'spark_ads_trends',
        gclid: '',
        fbclid: ''
      };
      sourceLabel = 'TikTok referral';
      description = 'Referred from viral TikTok challenge clip. First touch set to TikTok.';
    } else {
      sourceLabel = 'Direct traffic';
      description = 'Entered store URL directly. First touch set to Direct.';
    }

    setUtmParams(generatedUtms);
    setFirstTouchSource(source);
    setLastTouchSource(source);

    // Track in state source analytics
    setSourceAnalytics(prev => ({
      ...prev,
      [source]: {
        ...prev[source],
        visitors: prev[source].visitors + 1
      }
    }));

    setCurrentJourneySteps([
      { timestamp: new Date().toLocaleTimeString(), label: 'Visitor Arrived', description }
    ]);

    addTerminalPush('dataLayer', `Attribution Engine initialized: ${sourceLabel}`, {
      visitor_id: newSessId,
      first_touch: source,
      utm_params: generatedUtms,
      cookies: {
        tc_pro_first_touch: JSON.stringify({ source, campaign: generatedUtms.utm_campaign || 'none' }),
        tc_pro_session_id: newSessId
      }
    });

    addLog('page_view', `sess_init_${newSessId}`, 'GTM DataLayer', 'Store Homepage', 0, 'Success', `New visitor session (${newSessId}) mapped. Traffic Source attributed to [${source}].`);
  };

  // Type-safety casting helpers for source and product analytics arrays
  const getSourceValues = (): any[] => {
    return Object.values(sourceAnalytics) as any[];
  };

  const getProductValues = (): any[] => {
    return Object.values(productAnalytics) as any[];
  };
  
  // Checkout Fields
  const [billing, setBilling] = useState({
    firstName: 'John',
    lastName: 'Doe',
    email: 'john.doe@enterprise.com',
    phone: '+1 (555) 382-9412',
    city: 'San Francisco',
    state: 'CA',
    postcode: '94107',
    country: 'United States'
  });

  // Log States
  const [logs, setLogs] = useState<TelemetryLog[]>([
    {
      id: 'init-001',
      timestamp: new Date(Date.now() - 600000).toLocaleTimeString(),
      event: 'page_view',
      eventId: 'page_view_' + Math.floor(Math.random() * 10000),
      source: 'GTM DataLayer',
      product: 'Homepage View',
      value: 0,
      status: 'Success',
      details: 'Container loaded successfully. dataLayer initialized on window object.'
    }
  ]);
  
  // Terminal Push Streams
  const [terminalPushes, setTerminalPushes] = useState<{
    id: string;
    timestamp: string;
    type: 'dataLayer' | 'pixel' | 'capi' | 'ga4-mp';
    title: string;
    payload: any;
  }[]>([
    {
      id: 'term-init',
      timestamp: new Date().toLocaleTimeString(),
      type: 'dataLayer',
      title: 'window.dataLayer.push({ event: "page_view" })',
      payload: { event: 'page_view', developer: 'TrackCommerce Pro initialized' }
    }
  ]);

  // Code Viewer Selection
  const [selectedFile, setSelectedFile] = useState(pluginFiles[0]);
  const [copiedFile, setCopiedFile] = useState(false);
  const [copiedCodeLine, setCopiedCodeLine] = useState(false);
  const [expandedLogId, setExpandedLogId] = useState<string | null>(null);

  const terminalEndRef = useRef<HTMLDivElement>(null);

  // Auto-scroll terminal to bottom when new items are pushed
  useEffect(() => {
    terminalEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [terminalPushes]);

  // Compute dynamic Tracking Health Score
  const calculateHealthScore = () => {
    let score = 0;
    if (settings.enableGtm && settings.gtmContainerId.trim() !== '') score += 15;
    if (settings.enableGa4 && settings.ga4MeasurementId.trim() !== '') score += 20;
    if (settings.enablePixel && settings.metaPixelId.trim() !== '') score += 20;
    if (settings.enableCapi && settings.metaCapiToken.trim() !== '' && settings.metaPixelId.trim() !== '') score += 20;
    if (settings.enableGads && settings.gadsConversionId.trim() !== '' && settings.gadsConversionLabel.trim() !== '') score += 15;
    if (settings.enableConsentMode) score += 10;
    return score;
  };

  const healthScore = calculateHealthScore();

  // Helper to append telemetry log
  const addLog = (
    event: string,
    eventId: string,
    source: TelemetryLog['source'],
    product: string,
    value: number,
    status: 'Success' | 'Failed',
    details: string
  ) => {
    const newLog: TelemetryLog = {
      id: 'log-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
      timestamp: new Date().toLocaleTimeString(),
      event,
      eventId,
      source,
      product,
      value,
      status,
      details
    };
    setLogs(prev => [newLog, ...prev]);
  };

  // Helper to append terminal visual stream
  const addTerminalPush = (type: 'dataLayer' | 'pixel' | 'capi' | 'ga4-mp', title: string, payload: any) => {
    const newPush = {
      id: 'push-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
      timestamp: new Date().toLocaleTimeString(),
      type,
      title,
      payload
    };
    setTerminalPushes(prev => [...prev, newPush]);
  };

  // Simulating single product view_item event
  const triggerViewItem = (product: Product) => {
    setSelectedProduct(product);
    const eventId = `view_content_${product.id}_${Date.now()}`;
    
    // Attribution Logs
    setCurrentJourneySteps(prev => [
      ...prev,
      { timestamp: new Date().toLocaleTimeString(), label: 'View Product Page', description: `Viewed details for ${product.name}.` }
    ]);
    setProductAnalytics(prev => ({
      ...prev,
      [product.id]: {
        ...prev[product.id],
        views: (prev[product.id]?.views || 0) + 1
      }
    }));
    setSourceAnalytics(prev => ({
      ...prev,
      [trafficSource]: {
        ...prev[trafficSource],
        views: (prev[trafficSource]?.views || 0) + 1
      }
    }));

    // GTM dataLayer View Item
    const gtmPayload = {
      event: 'view_item',
      ecommerce: {
        currency: 'USD',
        value: product.price,
        items: [{
          item_id: product.id,
          item_name: product.name,
          item_category: product.category,
          price: product.price,
          quantity: 1
        }]
      }
    };
    
    if (settings.enableGtm) {
      addTerminalPush('dataLayer', 'dataLayer.push({ event: "view_item" })', gtmPayload);
      addLog('view_item', eventId, 'GTM DataLayer', product.name, product.price, 'Success', 'Product details viewed. Sent GA4 standard items list.');
    }

    // Meta Pixel viewContent
    const pixelPayload = {
      content_ids: [product.id],
      content_name: product.name,
      content_type: 'product',
      value: product.price,
      currency: 'USD'
    };

    if (settings.enablePixel && settings.metaPixelId) {
      addTerminalPush('pixel', `fbq('track', 'ViewContent', ..., { eventID: "${eventId}" })`, pixelPayload);
      addLog('ViewContent', eventId, 'Browser Tag', product.name, product.price, 'Success', 'Meta Pixel browser tag triggered with deduplication event ID.');
    }
  };

  // Simulating add_to_cart
  const handleAddToCart = (product: Product) => {
    // Add to cart state
    setCart(prev => {
      const existing = prev.find(item => item.product.id === product.id);
      if (existing) {
        return prev.map(item => item.product.id === product.id ? { ...item, quantity: item.quantity + 1 } : item);
      }
      return [...prev, { product, quantity: 1 }];
    });

    const eventId = `add_to_cart_${product.id}_${Date.now()}`;

    // Attribution Logs
    setCurrentJourneySteps(prev => [
      ...prev,
      { timestamp: new Date().toLocaleTimeString(), label: 'Add To Cart', description: `Added ${product.name} to shopping cart.` }
    ]);
    setProductAnalytics(prev => ({
      ...prev,
      [product.id]: {
        ...prev[product.id],
        addCart: (prev[product.id]?.addCart || 0) + 1
      }
    }));
    setSourceAnalytics(prev => ({
      ...prev,
      [trafficSource]: {
        ...prev[trafficSource],
        addCart: (prev[trafficSource]?.addCart || 0) + 1
      }
    }));

    // GTM dataLayer
    const gtmPayload = {
      event: 'add_to_cart',
      event_id: eventId,
      ecommerce: {
        currency: 'USD',
        value: product.price,
        items: [{
          item_id: product.id,
          item_name: product.name,
          item_category: product.category,
          price: product.price,
          quantity: 1
        }]
      }
    };

    if (settings.enableGtm) {
      addTerminalPush('dataLayer', 'dataLayer.push({ event: "add_to_cart" })', gtmPayload);
      addLog('add_to_cart', eventId, 'GTM DataLayer', product.name, product.price, 'Success', 'Item added to shopping cart. Saved event key in active WooCommerce session.');
    }

    // Meta Pixel
    const pixelPayload = {
      content_ids: [product.id],
      content_name: product.name,
      content_type: 'product',
      value: product.price,
      currency: 'USD'
    };

    if (settings.enablePixel && settings.metaPixelId) {
      addTerminalPush('pixel', `fbq('track', 'AddToCart', ..., { eventID: "${eventId}" })`, pixelPayload);
      addLog('AddToCart', eventId, 'Browser Tag', product.name, product.price, 'Success', 'Meta AddToCart browser trigger successfully executed.');
    }
  };

  // Simulating remove_from_cart
  const handleRemoveFromCart = (productId: string) => {
    const item = cart.find(i => i.product.id === productId);
    if (!item) return;

    setCart(prev => prev.filter(i => i.product.id !== productId));
    const eventId = `remove_from_cart_${productId}_${Date.now()}`;

    // Attribution Logs
    setCurrentJourneySteps(prev => [
      ...prev,
      { timestamp: new Date().toLocaleTimeString(), label: 'Remove From Cart', description: `Removed ${item.product.name} from shopping cart.` }
    ]);

    // GTM dataLayer
    const gtmPayload = {
      event: 'remove_from_cart',
      event_id: eventId,
      ecommerce: {
        currency: 'USD',
        value: item.product.price * item.quantity,
        items: [{
          item_id: item.product.id,
          item_name: item.product.name,
          item_category: item.product.category,
          price: item.product.price,
          quantity: item.quantity
        }]
      }
    };

    if (settings.enableGtm) {
      addTerminalPush('dataLayer', 'dataLayer.push({ event: "remove_from_cart" })', gtmPayload);
      addLog('remove_from_cart', eventId, 'GTM DataLayer', item.product.name, item.product.price * item.quantity, 'Success', 'Item removed from shopping cart. Session dataLayer queue updated.');
    }
  };

  // Simulating begin_checkout
  const handleBeginCheckout = () => {
    setIsCheckingOut(true);
    const eventId = `begin_checkout_${Date.now()}`;
    const totalValue = cart.reduce((sum, item) => sum + item.product.price * item.quantity, 0);

    const itemsPayload = cart.map(item => ({
      item_id: item.product.id,
      item_name: item.product.name,
      item_category: item.product.category,
      price: item.product.price,
      quantity: item.quantity
    }));

    // Attribution Logs
    setCurrentJourneySteps(prev => [
      ...prev,
      { timestamp: new Date().toLocaleTimeString(), label: 'Initiate Checkout', description: `Entered checkout page with ${cart.length} item(s).` }
    ]);
    setSourceAnalytics(prev => ({
      ...prev,
      [trafficSource]: {
        ...prev[trafficSource],
        addCart: Math.max(prev[trafficSource].addCart, prev[trafficSource].purchase + 1) // Ensure funnel logic holds
      }
    }));

    // GTM dataLayer
    const gtmPayload = {
      event: 'begin_checkout',
      event_id: eventId,
      ecommerce: {
        currency: 'USD',
        value: totalValue,
        items: itemsPayload
      }
    };

    if (settings.enableGtm) {
      addTerminalPush('dataLayer', 'dataLayer.push({ event: "begin_checkout" })', gtmPayload);
      addLog('begin_checkout', eventId, 'GTM DataLayer', `${cart.length} product(s)`, totalValue, 'Success', 'Initiated checkout layout. Captured items structure for GA4 pipeline.');
    }

    // Meta Pixel
    const pixelPayload = {
      content_ids: cart.map(i => i.product.id),
      content_type: 'product',
      value: totalValue,
      currency: 'USD',
      num_items: cart.length
    };

    if (settings.enablePixel && settings.metaPixelId) {
      addTerminalPush('pixel', `fbq('track', 'InitiateCheckout', ..., { eventID: "${eventId}" })`, pixelPayload);
      addLog('InitiateCheckout', eventId, 'Browser Tag', `${cart.length} item(s)`, totalValue, 'Success', 'Browser tag InitiateCheckout emitted successfully.');
    }
  };

  // Simulating order purchase completion (Browser + Server deduplicated telemetry dispatch)
  const handlePlaceOrder = () => {
    const orderId = 'wc_order_' + Math.floor(100000 + Math.random() * 900000);
    const eventId = `purchase_${orderId}_${Math.floor(Date.now() / 1000)}`;
    const totalValue = cart.reduce((sum, item) => sum + item.product.price * item.quantity, 0);
    const tax = Number((totalValue * 0.08).toFixed(2));
    const shipping = 15.00;
    const grandTotal = totalValue + tax + shipping;

    const itemsPayload = cart.map(item => ({
      item_id: item.product.id,
      item_name: item.product.name,
      item_category: item.product.category,
      price: item.product.price,
      quantity: item.quantity
    }));

    // 1. GTM Browser Push
    const gtmPayload = {
      event: 'purchase',
      event_id: eventId,
      ecommerce: {
        transaction_id: orderId,
        value: grandTotal,
        tax,
        shipping,
        currency: 'USD',
        items: itemsPayload
      }
    };

    if (settings.enableGtm) {
      addTerminalPush('dataLayer', 'dataLayer.push({ event: "purchase" })', gtmPayload);
      addLog('purchase', eventId, 'GTM DataLayer', `Order #${orderId}`, grandTotal, 'Success', `Purchase registered. Created checkout mapping for order received.`);
    }

    // 2. Meta Pixel Browser Trigger
    const pixelPayload = {
      content_ids: cart.map(i => i.product.id),
      content_type: 'product',
      value: grandTotal,
      currency: 'USD',
      num_items: cart.length
    };

    if (settings.enablePixel && settings.metaPixelId) {
      addTerminalPush('pixel', `fbq('track', 'Purchase', ..., { eventID: "${eventId}" })`, pixelPayload);
      addLog('Purchase', eventId, 'Browser Tag', `Order #${orderId}`, grandTotal, 'Success', 'Pixel client-side conversion fired. Preparing parallel CAPI server event.');
    }

    // 3. GA4 Measurement Protocol (Server-to-Server dispatch simulator)
    const ga4MpPayload = {
      client_id: '984719302.1690028471',
      non_personalized_ads: false,
      events: [{
        name: 'purchase',
        params: {
          transaction_id: orderId,
          value: grandTotal,
          tax,
          shipping,
          currency: 'USD',
          items: itemsPayload.map(i => ({ item_id: i.item_id, item_name: i.item_name, price: i.price, quantity: i.quantity })),
          engagement_time_msec: 100,
          session_id: '1690028482'
        }
      }]
    };

    if (settings.enableGa4 && settings.ga4MeasurementId) {
      setTimeout(() => {
        addTerminalPush('ga4-mp', 'GA4 Measurement Protocol Server Dispatch', ga4MpPayload);
        addLog('purchase', eventId, 'GA4 Measurement Protocol', `Server Order #${orderId}`, grandTotal, 'Success', 'Dispatched GA4 Measurement Protocol event to Google Analytics servers.');
      }, 400);
    }

    // 4. Meta Conversions API (CAPI Server-to-Server Dispatch)
    // Secure Hashing Simulator
    const sha256_hash = (str: string) => {
      // Basic mock hashing visualization
      return 'sha256_' + str.toLowerCase().replace(/[\s\W]/g, '').slice(0, 16) + '...';
    };

    const capiPayload = {
      data: [{
        event_name: 'Purchase',
        event_time: Math.floor(Date.now() / 1000),
        event_id: eventId,
        user_data: {
          em: [sha256_hash(billing.email)],
          ph: [sha256_hash(billing.phone)],
          fn: [sha256_hash(billing.firstName)],
          ln: [sha256_hash(billing.lastName)],
          ct: [sha256_hash(billing.city)],
          st: [sha256_hash(billing.state)],
          zp: [sha256_hash(billing.postcode)],
          country: [sha256_hash(billing.country)],
          client_ip_address: '162.210.192.4',
          client_user_agent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)...'
        },
        custom_data: {
          value: grandTotal,
          currency: 'USD',
          content_type: 'product',
          contents: cart.map(i => ({ id: i.product.id, quantity: i.quantity, price: i.product.price })),
          content_ids: cart.map(i => i.product.id)
        },
        action_source: 'website',
        event_source_url: `https://yourdomain.com/checkout/order-received/?key=wc_order_${orderId}`
      }]
    };

    if (settings.enableCapi && settings.metaCapiToken && settings.metaPixelId) {
      setTimeout(() => {
        addTerminalPush('capi', 'Meta CAPI (Server-to-Server Event: Purchase)', capiPayload);
        addLog('Purchase', eventId, 'Meta Conversions API', `Server CAPI #${orderId}`, grandTotal, 'Success', 'Securely SHA-256 hashed customer parameters and posted payload directly to Meta Graph servers.');
      }, 700);
    }

    // 5. Google Ads Conversion with Enhanced Conversions
    const gadsPayload = {
      send_to: `${settings.gadsConversionId}/${settings.gadsConversionLabel}`,
      value: grandTotal,
      currency: 'USD',
      transaction_id: orderId,
      user_data: {
        sha256_email_address: sha256_hash(billing.email),
        sha256_phone_number: sha256_hash(billing.phone),
        address: {
          sha256_first_name: sha256_hash(billing.firstName),
          sha256_last_name: sha256_hash(billing.lastName),
          postal_code: billing.postcode,
          country: billing.country
        }
      }
    };

    if (settings.enableGads && settings.gadsConversionId && settings.gadsConversionLabel) {
      setTimeout(() => {
        addTerminalPush('pixel', 'gtag("event", "conversion", ...)', gadsPayload);
        addLog('Google Ads Conversion', 'gads_' + orderId, 'Browser Tag', `Order #${orderId}`, grandTotal, 'Success', 'Dispatched Google Ads purchase conversion with SHA-256 hashed Enhanced Conversion parameters.');
      }, 550);
    }

    // Attribution Calculations & Journey Compilation
    const finalSteps = [
      ...currentJourneySteps,
      { timestamp: new Date().toLocaleTimeString(), label: 'Place Order (Conversion)', description: `Processed transaction ${orderId} total of $${grandTotal.toFixed(2)}.` }
    ];

    const completedJourney = {
      id: 'hjourney-' + Date.now(),
      visitorId: currentVisitorId,
      firstTouch: firstTouchSource,
      lastTouch: lastTouchSource,
      steps: finalSteps,
      purchaseAmount: grandTotal,
      campaign: utmParams.utm_campaign || 'Direct'
    };

    setHistoricJourneys(prev => [completedJourney, ...prev]);

    // Update traffic source metrics
    setSourceAnalytics(prev => ({
      ...prev,
      [trafficSource]: {
        ...prev[trafficSource],
        purchase: prev[trafficSource].purchase + 1,
        revenue: prev[trafficSource].revenue + grandTotal
      }
    }));

    // Update Product Analytics purchases count
    setProductAnalytics(prev => {
      const copy = { ...prev };
      cart.forEach(item => {
        if (!copy[item.product.id]) {
          copy[item.product.id] = { views: 0, addCart: 0, purchase: 0 };
        }
        copy[item.product.id].purchase += item.quantity;
      });
      return copy;
    });

    // Reset current active simulator session for the NEXT buyer
    const nextSessId = 'sess_' + Math.floor(100000 + Math.random() * 900000);
    setCurrentVisitorId(nextSessId);
    setCurrentJourneySteps([
      { timestamp: new Date().toLocaleTimeString(), label: 'Session Auto-Reset', description: 'Active buyer converted successfully. Initialized new tracking cookies.' }
    ]);

    // Clear cart and exit checkout modal
    setCart([]);
    setIsCheckingOut(false);
  };

  const copyToClipboard = (text: string, isFile: boolean) => {
    navigator.clipboard.writeText(text);
    if (isFile) {
      setCopiedFile(true);
      setTimeout(() => setCopiedFile(false), 2000);
    } else {
      setCopiedCodeLine(true);
      setTimeout(() => setCopiedCodeLine(false), 2000);
    }
  };

  return (
    <div className="min-h-screen bg-slate-900 text-slate-100 flex flex-col font-sans">
      
      {/* Top Header Navigation bar */}
      <header className="bg-slate-950 border-b border-slate-800 py-3 px-6 shrink-0 flex flex-col md:flex-row justify-between items-center gap-4">
        <div className="flex items-center gap-3">
          <div className="h-9 w-9 bg-gradient-to-tr from-sky-500 to-indigo-600 rounded-lg flex items-center justify-center font-bold text-lg text-white tracking-wider shadow-md">
            TC
          </div>
          <div>
            <h1 className="text-lg font-bold text-white tracking-tight flex items-center gap-2">
              TrackCommerce Pro <span className="text-xs bg-sky-950 text-sky-400 border border-sky-800 px-2 py-0.5 rounded-full font-normal">Plugin Suite</span>
            </h1>
            <p className="text-xs text-slate-400">Enterprise WooCommerce Tracker Playground & Code Generator</p>
          </div>
        </div>

        <nav className="flex bg-slate-900 p-1 rounded-lg border border-slate-800 gap-1">
          <button
            onClick={() => setActiveTab('playground')}
            className={`px-4 py-1.5 rounded-md text-xs font-medium transition flex items-center gap-2 ${
              activeTab === 'playground' 
                ? 'bg-sky-600 text-white shadow-sm' 
                : 'text-slate-400 hover:text-slate-200'
            }`}
          >
            <Play className="h-3.5 w-3.5" /> WooCommerce Playground
          </button>
          <button
            onClick={() => setActiveTab('wp-admin')}
            className={`px-4 py-1.5 rounded-md text-xs font-medium transition flex items-center gap-2 ${
              activeTab === 'wp-admin' 
                ? 'bg-sky-600 text-white shadow-sm' 
                : 'text-slate-400 hover:text-slate-200'
            }`}
          >
            <Activity className="h-3.5 w-3.5" /> WP Admin Panel
          </button>
          <button
            onClick={() => setActiveTab('code-explorer')}
            className={`px-4 py-1.5 rounded-md text-xs font-medium transition flex items-center gap-2 ${
              activeTab === 'code-explorer' 
                ? 'bg-sky-600 text-white shadow-sm' 
                : 'text-slate-400 hover:text-slate-200'
            }`}
          >
            <Code className="h-3.5 w-3.5" /> Source Code Explorer
          </button>
        </nav>
      </header>

      {/* Main body content area */}
      <main className="grow overflow-hidden flex flex-col md:flex-row">
        
        {/* TAB 1: WOOCONMERC PLAYGROUND SIMULATOR */}
        {activeTab === 'playground' && (
          <div className="grow flex flex-col lg:flex-row h-full overflow-hidden">
            
            {/* Left Card: Simulated Shop */}
            <div className="lg:w-1/2 p-6 overflow-y-auto flex flex-col border-b lg:border-b-0 lg:border-r border-slate-800 bg-slate-950/40">
              <div className="flex justify-between items-center mb-6">
                <div>
                  <h2 className="text-lg font-bold text-white flex items-center gap-2">
                    <ShoppingBag className="text-sky-500" />
                    WooCommerce Storefront
                  </h2>
                  <p className="text-xs text-slate-400">Trigger standard buyer journeys to simulate dataLayer tracking.</p>
                </div>
                
                {cart.length > 0 && (
                  <button
                    onClick={handleBeginCheckout}
                    className="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-4 py-2 rounded-lg flex items-center gap-2 shadow-lg transition"
                  >
                    Proceed to Checkout ({cart.reduce((sum, i) => sum + i.quantity, 0)} items) <ArrowRight className="h-3.5 w-3.5" />
                  </button>
                )}
              </div>

              {/* Shop Catalog */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                {DEMO_PRODUCTS.map((product) => (
                  <div key={product.id} className="bg-slate-900 border border-slate-800 rounded-xl overflow-hidden hover:border-slate-700 transition flex flex-col group">
                    <div className="h-40 overflow-hidden relative">
                      <img src={product.image} alt={product.name} className="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
                      <div className="absolute top-2 right-2 bg-slate-950/80 text-sky-400 border border-sky-900/50 text-[10px] px-2 py-0.5 rounded font-mono font-semibold">
                        {product.id}
                      </div>
                    </div>
                    <div className="p-4 flex flex-col grow">
                      <span className="text-[10px] uppercase tracking-wider font-mono text-slate-400 font-bold mb-1 block">
                        {product.category}
                      </span>
                      <h3 className="font-semibold text-white text-sm leading-tight mb-2 grow group-hover:text-sky-400 transition">
                        {product.name}
                      </h3>
                      <div className="flex justify-between items-center mt-3 pt-3 border-t border-slate-800/80">
                        <span className="text-base font-bold text-white">${product.price.toFixed(2)}</span>
                        <div className="flex gap-1">
                          <button
                            onClick={() => triggerViewItem(product)}
                            className="bg-slate-800 hover:bg-slate-700 text-slate-300 p-1.5 rounded-lg text-xs"
                            title="Simulate Single Product View"
                          >
                            <Eye className="h-4 w-4" />
                          </button>
                          <button
                            onClick={() => handleAddToCart(product)}
                            className="bg-sky-600 hover:bg-sky-500 text-white font-medium text-xs px-2.5 py-1.5 rounded-lg flex items-center gap-1 transition"
                          >
                            Add to Cart
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                ))}
              </div>

              {/* Cart Drawer preview */}
              <div className="bg-slate-900/80 rounded-xl p-5 border border-slate-800">
                <h3 className="text-sm font-bold text-white mb-4 flex items-center gap-2">
                  Shopping Cart Status {cart.length === 0 && <span className="font-normal text-xs text-slate-500">(Empty)</span>}
                </h3>
                {cart.length > 0 ? (
                  <div className="space-y-3">
                    {cart.map((item) => (
                      <div key={item.product.id} className="flex justify-between items-center bg-slate-950 p-3 rounded-lg border border-slate-800">
                        <div className="flex items-center gap-3">
                          <img src={item.product.image} className="w-10 h-10 rounded object-cover" />
                          <div>
                            <h4 className="text-xs font-semibold text-white">{item.product.name}</h4>
                            <span className="text-[10px] text-slate-400">Qty: {item.quantity} × ${item.product.price}</span>
                          </div>
                        </div>
                        <button
                          onClick={() => handleRemoveFromCart(item.product.id)}
                          className="text-rose-400 hover:text-rose-300 p-1.5 hover:bg-rose-950/25 rounded-md"
                        >
                          <Trash2 className="h-4 w-4" />
                        </button>
                      </div>
                    ))}
                    <div className="flex justify-between items-center pt-3 border-t border-slate-800 text-sm">
                      <span className="font-semibold text-slate-300">Total Cart Value:</span>
                      <span className="font-bold text-white text-base">
                        ${cart.reduce((sum, item) => sum + item.product.price * item.quantity, 0).toFixed(2)}
                      </span>
                    </div>
                  </div>
                ) : (
                  <div className="text-center py-6 text-xs text-slate-500">
                    Your shopping cart is empty. Click "Add to Cart" above to populate items and test conversion telemetry triggers.
                  </div>
                )}
              </div>
            </div>

            {/* Right Card: Telemetry Push Console Terminal */}
            <div className="lg:w-1/2 p-6 flex flex-col bg-slate-950 overflow-hidden">
              <div className="flex justify-between items-center mb-4 shrink-0">
                <div>
                  <h2 className="text-sm font-bold text-slate-200 flex items-center gap-2">
                    <Terminal className="text-sky-400" />
                    Event Telemetry Tracer (Client/Server logs)
                  </h2>
                  <p className="text-[11px] text-slate-400 font-mono">Live output streams of window.dataLayer and API dispatches</p>
                </div>
                <button
                  onClick={() => setTerminalPushes([])}
                  className="text-[10px] text-slate-500 hover:text-slate-300 border border-slate-800 px-2 py-1 rounded"
                >
                  Clear Console
                </button>
              </div>

              {/* Streaming Output console window */}
              <div className="grow bg-slate-950 border border-slate-800 rounded-xl p-4 font-mono text-xs overflow-y-auto space-y-4 shadow-inner max-h-[calc(100vh-210px)]">
                {terminalPushes.length === 0 ? (
                  <div className="text-slate-600 text-center py-12">
                    Console idle. Trigger shop events on the left to inspect raw GTM pushes, browser pixel hits, and secure CAPI dispatches.
                  </div>
                ) : (
                  terminalPushes.map((push) => (
                    <div key={push.id} className="border-l-2 pl-3 border-slate-800 py-0.5 space-y-1">
                      <div className="flex justify-between items-center text-[10px] text-slate-500">
                        <span className="flex items-center gap-2 font-semibold">
                          {push.type === 'dataLayer' && <span className="text-sky-400">● GTM dataLayer</span>}
                          {push.type === 'pixel' && <span className="text-purple-400">● Meta Pixel Tag</span>}
                          {push.type === 'capi' && <span className="text-pink-400">● Meta Server CAPI</span>}
                          {push.type === 'ga4-mp' && <span className="text-emerald-400">● GA4 MP Server</span>}
                          <span>[{push.timestamp}]</span>
                        </span>
                        <span className="text-slate-600 font-bold">{push.title}</span>
                      </div>
                      <pre className="bg-slate-900/50 p-2.5 rounded-md text-[11px] text-slate-300 overflow-x-auto whitespace-pre-wrap leading-relaxed shadow-sm">
                        {JSON.stringify(push.payload, null, 2)}
                      </pre>
                    </div>
                  ))
                )}
                <div ref={terminalEndRef} />
              </div>
            </div>
          </div>
        )}

        {/* TAB 2: WP ADMIN SIMULATOR */}
        {activeTab === 'wp-admin' && (
          <div className="grow flex overflow-hidden">
            
            {/* Admin Sidebar Rail */}
            <div className="w-56 bg-slate-950 border-r border-slate-800 p-4 shrink-0 flex flex-col justify-between">
              <div className="space-y-4">
                <div className="text-[10px] uppercase font-bold tracking-wider text-slate-500 font-mono">
                  WordPress Dashboard
                </div>
                <div className="space-y-1">
                  <button
                    onClick={() => setWpSubTab('dashboard')}
                    className={`w-full text-left px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2.5 transition ${
                      wpSubTab === 'dashboard' 
                        ? 'bg-sky-950 text-sky-400 border border-sky-800' 
                        : 'text-slate-300 hover:bg-slate-900'
                    }`}
                  >
                    <Activity className="h-4 w-4" /> Debugger Dashboard
                  </button>
                  <button
                    onClick={() => setWpSubTab('settings')}
                    className={`w-full text-left px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2.5 transition ${
                      wpSubTab === 'settings' 
                        ? 'bg-sky-950 text-sky-400 border border-sky-800' 
                        : 'text-slate-300 hover:bg-slate-900'
                    }`}
                  >
                    <SettingsIcon className="h-4 w-4" /> Tracking Settings
                  </button>
                  <button
                    onClick={() => setWpSubTab('attribution')}
                    className={`w-full text-left px-3 py-2 rounded-lg text-xs font-semibold flex items-center gap-2.5 transition ${
                      wpSubTab === 'attribution' 
                        ? 'bg-sky-950 text-sky-400 border border-sky-800' 
                        : 'text-slate-300 hover:bg-slate-900'
                    }`}
                  >
                    <TrendingUp className="h-4 w-4" /> Attribution Funnels
                  </button>
                </div>
              </div>

              <div className="bg-slate-900/50 p-3 rounded-lg border border-slate-800">
                <div className="text-[10px] font-bold text-slate-400 mb-1">WooCommerce Integration</div>
                <div className="text-[11px] text-emerald-400 flex items-center gap-1.5 font-semibold">
                  <span className="h-2 w-2 bg-emerald-500 rounded-full animate-pulse"></span> WC Core Active
                </div>
              </div>
            </div>

            {/* Admin Right Panel content */}
            <div className="grow p-6 overflow-y-auto bg-slate-900/35 flex flex-col">
              
              {wpSubTab === 'dashboard' ? (
                <div className="space-y-6">
                  
                  {/* Top Stats summary cards */}
                  <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
                    
                    {/* Health Card */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between">
                      <div className="text-xs text-slate-400 font-semibold mb-2">Tracking Health Score</div>
                      <div className="flex items-baseline gap-2">
                        <span className={`text-4xl font-extrabold ${healthScore >= 75 ? 'text-emerald-400' : (healthScore >= 50 ? 'text-yellow-400' : 'text-rose-500')}`}>
                          {healthScore}%
                        </span>
                        <span className="text-xs text-slate-500">/ 100</span>
                      </div>
                      <div className="text-[10px] mt-3 font-mono text-slate-500">
                        {healthScore >= 100 ? '✔ Fully Tracked CAPI & Browser' : 'ℹ Incomplete configurations'}
                      </div>
                    </div>

                    {/* GA4 connected */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between">
                      <div className="text-xs text-slate-400 font-semibold mb-2">GA4 measurement pipeline</div>
                      <div className="text-sm font-bold text-white flex items-center gap-2">
                        <span className={`h-2.5 w-2.5 rounded-full ${settings.enableGa4 && settings.ga4MeasurementId ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                        {settings.enableGa4 && settings.ga4MeasurementId ? 'Active & Calibrated' : 'G-ID Config Missing'}
                      </div>
                      <div className="text-[10px] font-mono text-slate-500 mt-2">
                        ID: {settings.ga4MeasurementId || 'Not set'}
                      </div>
                    </div>

                    {/* Meta pixel */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between">
                      <div className="text-xs text-slate-400 font-semibold mb-2">Meta Pixel tag</div>
                      <div className="text-sm font-bold text-white flex items-center gap-2">
                        <span className={`h-2.5 w-2.5 rounded-full ${settings.enablePixel && settings.metaPixelId ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                        {settings.enablePixel && settings.metaPixelId ? 'Active on Frontend' : 'Pixel ID Missing'}
                      </div>
                      <div className="text-[10px] font-mono text-slate-500 mt-2">
                        ID: {settings.metaPixelId || 'Not set'}
                      </div>
                    </div>

                    {/* Meta CAPI */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between">
                      <div className="text-xs text-slate-400 font-semibold mb-2">Meta CAPI server channel</div>
                      <div className="text-sm font-bold text-white flex items-center gap-2">
                        <span className={`h-2.5 w-2.5 rounded-full ${settings.enableCapi && settings.metaCapiToken ? 'bg-emerald-500' : 'bg-rose-500'}`} />
                        {settings.enableCapi && settings.metaCapiToken ? 'Sync dispatched' : 'Token Missing'}
                      </div>
                      <div className="text-[10px] font-mono text-slate-500 mt-2 truncate max-w-full">
                        {settings.metaCapiToken ? 'EAAG...Token Active' : 'Configure token in settings'}
                      </div>
                    </div>
                  </div>

                   {/* Health checklists */}
                  <div className="bg-slate-900 border border-slate-800 rounded-xl p-5">
                    <h3 className="text-sm font-bold text-slate-200 mb-4">Telemetry Calibration Checklist</h3>
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                      <div className="space-y-3">
                        <div className="flex items-center gap-2">
                          {settings.enableGtm && settings.gtmContainerId ? (
                            <CheckCircle className="h-4 w-4 text-emerald-400 shrink-0" />
                          ) : (
                            <ShieldAlert className="h-4 w-4 text-yellow-500 shrink-0" />
                          )}
                          <span className="text-slate-300">GTM Container Script: <span className="font-semibold text-slate-400 truncate max-w-[120px] inline-block align-bottom">{settings.gtmContainerId || 'Missing'}</span></span>
                        </div>
                        <div className="flex items-center gap-2">
                          {settings.enableGa4 && settings.ga4MeasurementId ? (
                            <CheckCircle className="h-4 w-4 text-emerald-400 shrink-0" />
                          ) : (
                            <ShieldAlert className="h-4 w-4 text-yellow-500 shrink-0" />
                          )}
                          <span className="text-slate-300">GA4 Client Integration: <span className="font-semibold text-slate-400 truncate max-w-[120px] inline-block align-bottom">{settings.ga4MeasurementId || 'Missing'}</span></span>
                        </div>
                      </div>

                      <div className="space-y-3">
                        <div className="flex items-center gap-2">
                          {settings.enablePixel && settings.metaPixelId ? (
                            <CheckCircle className="h-4 w-4 text-emerald-400 shrink-0" />
                          ) : (
                            <ShieldAlert className="h-4 w-4 text-yellow-500 shrink-0" />
                          )}
                          <span className="text-slate-300">Browser Meta Pixel Tag: <span className="font-semibold text-slate-400 truncate max-w-[120px] inline-block align-bottom">{settings.metaPixelId || 'Missing'}</span></span>
                        </div>
                        <div className="flex items-center gap-2">
                          {settings.enableCapi && settings.metaCapiToken && settings.metaPixelId ? (
                            <CheckCircle className="h-4 w-4 text-emerald-400 shrink-0" />
                          ) : (
                            <ShieldAlert className="h-4 w-4 text-yellow-500 shrink-0" />
                          )}
                          <span className="text-slate-300">Server CAPI handshake: <span className="font-semibold text-slate-400">{settings.metaCapiToken ? 'Verified' : 'Missing'}</span></span>
                        </div>
                      </div>

                      <div className="space-y-3">
                        <div className="flex items-center gap-2">
                          {settings.enableGads && settings.gadsConversionId && settings.gadsConversionLabel ? (
                            <CheckCircle className="h-4 w-4 text-emerald-400 shrink-0" />
                          ) : (
                            <ShieldAlert className="h-4 w-4 text-yellow-500 shrink-0" />
                          )}
                          <span className="text-slate-300">Google Ads Enhanced: <span className="font-semibold text-slate-400">{settings.enableGads ? 'Active' : 'Missing'}</span></span>
                        </div>
                        <div className="flex items-center gap-2">
                          {settings.enableConsentMode ? (
                            <CheckCircle className="h-4 w-4 text-emerald-400 shrink-0" />
                          ) : (
                            <ShieldAlert className="h-4 w-4 text-yellow-500 shrink-0" />
                          )}
                          <span className="text-slate-300">Consent Mode v2 compliance: <span className="font-semibold text-slate-400">{settings.enableConsentMode ? 'Cohesive' : 'Inactive'}</span></span>
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* Conversion Funnel & Revenue Analytics (Module 7 & 8) */}
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {/* Funnel Box */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                      <div className="flex justify-between items-center">
                        <h3 className="text-sm font-bold text-slate-200">Real-Time Conversion Funnel</h3>
                        <span className="text-[10px] bg-sky-950 text-sky-400 border border-sky-900 px-2 py-0.5 rounded font-mono font-semibold">GA4 & Meta Merged</span>
                      </div>
                      
                      <div className="space-y-3.5">
                        {/* View Item */}
                        <div>
                          <div className="flex justify-between text-xs mb-1">
                            <span className="text-slate-400">1. Product Detail Views (view_item)</span>
                            <span className="font-semibold text-slate-200 font-mono">
                              {logs.filter(l => l.event === 'view_item' || l.event === 'ViewContent').length} events
                            </span>
                          </div>
                          <div className="w-full bg-slate-950 h-2 rounded-full overflow-hidden border border-slate-800">
                            <div 
                              className="bg-sky-500 h-full rounded-full transition-all duration-500" 
                              style={{ width: logs.filter(l => l.event === 'view_item' || l.event === 'ViewContent').length > 0 ? '100%' : '0%' }}
                            />
                          </div>
                        </div>

                        {/* Add to Cart */}
                        <div>
                          <div className="flex justify-between text-xs mb-1">
                            <span className="text-slate-400">2. Cart Additions (add_to_cart)</span>
                            <span className="font-semibold text-slate-200 font-mono">
                              {logs.filter(l => l.event === 'add_to_cart' || l.event === 'AddToCart').length} events
                            </span>
                          </div>
                          <div className="w-full bg-slate-950 h-2 rounded-full overflow-hidden border border-slate-800">
                            <div 
                              className="bg-indigo-500 h-full rounded-full transition-all duration-500" 
                              style={{ 
                                width: `${Math.min(100, (logs.filter(l => l.event === 'add_to_cart' || l.event === 'AddToCart').length / Math.max(1, logs.filter(l => l.event === 'view_item' || l.event === 'ViewContent').length)) * 100)}%` 
                              }}
                            />
                          </div>
                        </div>

                        {/* Begin Checkout */}
                        <div>
                          <div className="flex justify-between text-xs mb-1">
                            <span className="text-slate-400">3. Checkout Initiated (begin_checkout)</span>
                            <span className="font-semibold text-slate-200 font-mono">
                              {logs.filter(l => l.event === 'begin_checkout' || l.event === 'InitiateCheckout').length} events
                            </span>
                          </div>
                          <div className="w-full bg-slate-950 h-2 rounded-full overflow-hidden border border-slate-800">
                            <div 
                              className="bg-purple-500 h-full rounded-full transition-all duration-500" 
                              style={{ 
                                width: `${Math.min(100, (logs.filter(l => l.event === 'begin_checkout' || l.event === 'InitiateCheckout').length / Math.max(1, logs.filter(l => l.event === 'add_to_cart' || l.event === 'AddToCart').length)) * 100)}%` 
                              }}
                            />
                          </div>
                        </div>

                        {/* Purchase */}
                        <div>
                          <div className="flex justify-between text-xs mb-1">
                            <span className="text-slate-400">4. Orders Placed (purchase)</span>
                            <span className="font-semibold text-emerald-400 font-mono">
                              {logs.filter(l => l.event === 'purchase' || l.event === 'Purchase').length} conversions
                            </span>
                          </div>
                          <div className="w-full bg-slate-950 h-2 rounded-full overflow-hidden border border-slate-800">
                            <div 
                              className="bg-emerald-500 h-full rounded-full transition-all duration-500" 
                              style={{ 
                                width: `${Math.min(100, (logs.filter(l => l.event === 'purchase' || l.event === 'Purchase').length / Math.max(1, logs.filter(l => l.event === 'begin_checkout' || l.event === 'InitiateCheckout').length)) * 100)}%` 
                              }}
                            />
                          </div>
                        </div>
                      </div>
                    </div>

                    {/* Revenue Metrics Panel */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                      <h3 className="text-sm font-bold text-slate-200">Attributed Revenue Analytics</h3>
                      <div className="grid grid-cols-2 gap-4">
                        <div className="bg-slate-950 border border-slate-800 p-4 rounded-lg">
                          <div className="text-[10px] text-slate-400 uppercase font-bold">Total Sales Valuated</div>
                          <div className="text-xl font-bold text-white mt-1 font-mono">
                            ${logs.filter(l => (l.event === 'purchase' || l.event === 'Purchase') && l.source === 'GTM DataLayer').reduce((acc, curr) => acc + curr.value, 0).toFixed(2)}
                          </div>
                        </div>
                        <div className="bg-slate-950 border border-slate-800 p-4 rounded-lg">
                          <div className="text-[10px] text-slate-400 uppercase font-bold font-sans">Attribution Coverage</div>
                          <div className="text-xl font-bold text-emerald-400 mt-1">
                            {settings.enableCapi ? '100% (Browser+CAPI)' : '62% (Browser-only)'}
                          </div>
                        </div>
                        <div className="bg-slate-950 border border-slate-800 p-4 rounded-lg">
                          <div className="text-[10px] text-slate-400 uppercase font-bold">Deduplicated Ratio</div>
                          <div className="text-xl font-bold text-sky-400 mt-1 font-mono">
                            {settings.enableCapi && settings.enablePixel ? '1:1 Solid' : 'N/A'}
                          </div>
                        </div>
                        <div className="bg-slate-950 border border-slate-800 p-4 rounded-lg">
                          <div className="text-[10px] text-slate-400 uppercase font-bold">Consent compliance</div>
                          <div className="text-xl font-bold text-indigo-400 mt-1">
                            {settings.enableConsentMode ? 'Cohesive' : 'Unguarded'}
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* AI Tracking Assistant Panel (Module 9) */}
                  <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                    <div className="flex justify-between items-center">
                      <div className="flex items-center gap-2">
                        <RefreshCw className="h-4 w-4 text-sky-400 animate-spin" style={{ animationDuration: '6s' }} />
                        <h3 className="text-sm font-bold text-slate-200">TrackCommerce Pro - AI Diagnostic Assistant</h3>
                      </div>
                      <span className="text-[10px] bg-emerald-950 text-emerald-400 border border-emerald-900 px-2 py-0.5 rounded font-mono font-semibold">Enterprise Ready</span>
                    </div>

                    <div className="bg-slate-950 border border-slate-850 p-4 rounded-lg space-y-3 text-xs leading-normal">
                      <div className="text-slate-200 font-semibold flex items-center gap-2">
                        <span className="h-1.5 w-1.5 rounded-full bg-sky-400 animate-ping"></span>
                        Deep Audit Diagnostic Report:
                      </div>
                      
                      <div className="space-y-3 divide-y divide-slate-800/60 text-slate-300">
                        {/* 1. Consent Audit */}
                        <div className="pt-0 pb-2">
                          {!settings.enableConsentMode ? (
                            <div>
                              <div className="text-rose-400 font-semibold flex items-center gap-1.5">
                                ⚠ Consent Mode v2 compliance gap detected.
                              </div>
                              <p className="text-slate-400 text-[11px] mt-1">
                                European Economic Area (EEA) privacy policies require explicit user consent states mapping to browser trackers. Enable the Consent Mode toggle inside settings to inject default tags automatically.
                              </p>
                            </div>
                          ) : (
                            <div>
                              <div className="text-emerald-400 font-semibold flex items-center gap-1.5">
                                ✔ Consent Mode v2 loaded correctly.
                              </div>
                              <p className="text-slate-400 text-[11px] mt-1">
                                Default states (ad_storage, analytics_storage) are initialized gracefully at wp_head index before GTM script loading triggers.
                              </p>
                            </div>
                          )}
                        </div>

                        {/* 2. Deduplication check */}
                        <div className="pt-3 pb-2">
                          {settings.enablePixel && !settings.enableCapi ? (
                            <div>
                              <div className="text-yellow-400 font-semibold flex items-center gap-1.5">
                                ⚠ Sub-optimal attribution coverage (CAPI disabled).
                              </div>
                              <p className="text-slate-400 text-[11px] mt-1">
                                Browser ad-blockers and iOS policies limit up to 35% of client pixel conversions. Toggle Conversions API (CAPI) on settings page to deploy redundant server-to-server dispatching with shared deduplication keys.
                              </p>
                            </div>
                          ) : (settings.enablePixel && settings.enableCapi) ? (
                            <div>
                              <div className="text-emerald-400 font-semibold flex items-center gap-1.5">
                                ✔ Deduplicated dual-attribution is configured correctly.
                              </div>
                              <p className="text-slate-400 text-[11px] mt-1">
                                Parallel browser triggers and server-side Graph dispatches publish matched event IDs. Meta will safely resolve duplication conflicts without double counting sales.
                              </p>
                            </div>
                          ) : (
                            <div>
                              <div className="text-slate-400 font-semibold flex items-center gap-1.5">
                                ℹ Meta Pixel credentials are not active.
                              </div>
                              <p className="text-slate-500 text-[11px] mt-1">
                                Add your Pixel ID and conversions token inside WordPress options to track and optimize social ad campaign returns.
                              </p>
                            </div>
                          )}
                        </div>

                        {/* 3. Google Ads check */}
                        <div className="pt-3 pb-1">
                          {settings.enableGads && settings.gadsConversionId ? (
                            <div>
                              <div className="text-emerald-400 font-semibold flex items-center gap-1.5">
                                ✔ Google Ads tracking fully calibrated.
                              </div>
                              <p className="text-slate-400 text-[11px] mt-1">
                                Enhanced Conversions hashes customer email and phone using client-side SHA-256 routines before conversion tags dispatch. No plain-text data leaves the secure customer viewport.
                              </p>
                            </div>
                          ) : (
                            <div>
                              <div className="text-slate-400 font-semibold flex items-center gap-1.5">
                                ℹ Google Ads Conversion channel is idle.
                              </div>
                              <p className="text-slate-500 text-[11px] mt-1">
                                Enable Google Ads Conversion tracking to attribute search ads to checkout transactions.
                              </p>
                            </div>
                          )}
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* Debugger Logs Table */}
                  <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col grow">
                    <div className="flex justify-between items-center mb-4">
                      <div>
                        <h3 className="text-sm font-bold text-slate-200">TrackCommerce Pro Admin Telemetry Debugger</h3>
                        <p className="text-xs text-slate-400">Expanded view matches Browser tags with Server CAPI for zero duplication.</p>
                      </div>
                      <button
                        onClick={() => setLogs([])}
                        className="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg border border-slate-700"
                      >
                        Clear Debugger logs
                      </button>
                    </div>

                    <div className="overflow-x-auto">
                      <table className="w-full text-left text-xs">
                        <thead>
                          <tr className="border-b border-slate-800 text-slate-400">
                            <th className="py-3 px-4 font-semibold">Timestamp</th>
                            <th className="py-3 px-4 font-semibold">Event Name</th>
                            <th className="py-3 px-4 font-semibold">Source channel</th>
                            <th className="py-3 px-4 font-semibold">Product/Context</th>
                            <th className="py-3 px-4 font-semibold">Value</th>
                            <th className="py-3 px-4 font-semibold">Event ID</th>
                            <th className="py-3 px-4 font-semibold text-right">Status</th>
                          </tr>
                        </thead>
                        <tbody>
                          {logs.length === 0 ? (
                            <tr>
                              <td colSpan={7} className="py-12 text-center text-slate-500">
                                No events recorded yet. Perform actions (view details, add to cart, check out, purchase) on the WooCommerce storefront.
                              </td>
                            </tr>
                          ) : (
                            logs.map((log) => (
                              <>
                                <tr 
                                  key={log.id} 
                                  onClick={() => setExpandedLogId(expandedLogId === log.id ? null : log.id)}
                                  className="border-b border-slate-800/60 hover:bg-slate-800/30 cursor-pointer transition text-slate-300"
                                >
                                  <td className="py-3 px-4 font-mono text-slate-400">{log.timestamp}</td>
                                  <td className="py-3 px-4 font-bold text-sky-400">{log.event}</td>
                                  <td className="py-3 px-4">
                                    <span className="bg-slate-800 text-slate-300 border border-slate-700 px-2 py-0.5 rounded text-[10px] font-semibold">
                                      {log.source}
                                    </span>
                                  </td>
                                  <td className="py-3 px-4 truncate max-w-[150px]">{log.product}</td>
                                  <td className="py-3 px-4 font-mono text-slate-200">${log.value.toFixed(2)}</td>
                                  <td className="py-3 px-4 font-mono text-slate-400 truncate max-w-[120px]">{log.eventId || '-'}</td>
                                  <td className="py-3 px-4 text-right">
                                    <span className="text-emerald-400 font-bold">✔ OK</span>
                                  </td>
                                </tr>
                                {expandedLogId === log.id && (
                                  <tr className="bg-slate-950/40 border-b border-slate-800/80">
                                    <td colSpan={7} className="p-4">
                                      <div className="space-y-3 text-slate-300 text-xs">
                                        <div className="bg-slate-900 border border-slate-800 p-3 rounded-lg">
                                          <div className="font-bold text-slate-400 mb-1">Payload Details:</div>
                                          <p className="text-slate-300 font-mono text-[11px]">{log.details}</p>
                                        </div>
                                        <div className="flex items-start gap-3 bg-sky-950/20 border border-sky-900/40 p-3 rounded-lg text-sky-400">
                                          <HelpCircle className="h-5 w-5 shrink-0" />
                                          <div>
                                            <div className="font-bold mb-1">Deduplication Matching alignment keys</div>
                                            <p className="text-slate-300 leading-normal">
                                              This event uses key <span className="font-mono bg-sky-950 text-sky-300 px-1.5 py-0.5 rounded border border-sky-800">{log.eventId}</span>.
                                              When Meta Pixel tag (browser) and Meta Conversions API (server-side) send the identical conversion event with this specific key, Meta's servers merge them into a single conversion count, eliminating double counting entirely.
                                            </p>
                                          </div>
                                        </div>
                                      </div>
                                    </td>
                                  </tr>
                                )}
                              </>
                            ))
                          )}
                        </tbody>
                      </table>
                    </div>
                  </div>

                </div>
              ) : wpSubTab === 'settings' ? (
                
                /* Subtab Settings Page */
                <div className="bg-slate-900 border border-slate-800 rounded-xl p-6 max-w-3xl space-y-6">
                  <div>
                    <h2 className="text-sm font-bold text-white">TrackCommerce Pro Tracking Credentials</h2>
                    <p className="text-xs text-slate-400">Update container IDs, measurement tokens, and toggles to test client/server outputs instantly.</p>
                  </div>

                  <div className="space-y-4 text-xs">
                    
                    {/* GTM box */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                      <div className="flex justify-between items-center border-b border-slate-800 pb-2">
                        <span className="font-bold text-slate-200 flex items-center gap-2">
                          <Globe className="text-sky-400 h-4 w-4" /> Google Tag Manager (GTM)
                        </span>
                        <input
                          type="checkbox"
                          checked={settings.enableGtm}
                          onChange={(e) => setSettings(prev => ({ ...prev, enableGtm: e.target.checked }))}
                          className="rounded text-sky-600 bg-slate-900 border-slate-800"
                        />
                      </div>
                      <div className="space-y-2">
                        <label className="block text-slate-400 font-semibold">GTM Container ID</label>
                        <input
                          type="text"
                          value={settings.gtmContainerId}
                          onChange={(e) => setSettings(prev => ({ ...prev, gtmContainerId: e.target.value }))}
                          placeholder="e.g. GTM-XXXXXXX"
                          className="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-slate-100"
                        />
                      </div>
                    </div>

                    {/* GA4 box */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                      <div className="flex justify-between items-center border-b border-slate-800 pb-2">
                        <span className="font-bold text-slate-200 flex items-center gap-2">
                          <Server className="text-emerald-400 h-4 w-4" /> Google Analytics 4 (GA4)
                        </span>
                        <input
                          type="checkbox"
                          checked={settings.enableGa4}
                          onChange={(e) => setSettings(prev => ({ ...prev, enableGa4: e.target.checked }))}
                          className="rounded text-emerald-600 bg-slate-900 border-slate-800"
                        />
                      </div>
                      <div className="space-y-2">
                        <label className="block text-slate-400 font-semibold">GA4 Measurement ID</label>
                        <input
                          type="text"
                          value={settings.ga4MeasurementId}
                          onChange={(e) => setSettings(prev => ({ ...prev, ga4MeasurementId: e.target.value }))}
                          placeholder="e.g. G-XXXXXXXXXX"
                          className="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-slate-100"
                        />
                      </div>
                    </div>

                    {/* Pixel ID */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                      <div className="flex justify-between items-center border-b border-slate-800 pb-2">
                        <span className="font-bold text-slate-200 flex items-center gap-2">
                          <Activity className="text-purple-400 h-4 w-4" /> Meta Pixel
                        </span>
                        <input
                          type="checkbox"
                          checked={settings.enablePixel}
                          onChange={(e) => setSettings(prev => ({ ...prev, enablePixel: e.target.checked }))}
                          className="rounded text-purple-600 bg-slate-900 border-slate-800"
                        />
                      </div>
                      <div className="space-y-2">
                        <label className="block text-slate-400 font-semibold">Meta Pixel ID</label>
                        <input
                          type="text"
                          value={settings.metaPixelId}
                          onChange={(e) => setSettings(prev => ({ ...prev, metaPixelId: e.target.value }))}
                          placeholder="e.g. 123456789012345"
                          className="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-slate-100"
                        />
                      </div>
                    </div>

                    {/* CAPI Token */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                      <div className="flex justify-between items-center border-b border-slate-800 pb-2">
                        <span className="font-bold text-slate-200 flex items-center gap-2">
                          <Activity className="text-pink-400 h-4 w-4" /> Meta Conversions API (CAPI)
                        </span>
                        <input
                          type="checkbox"
                          checked={settings.enableCapi}
                          onChange={(e) => setSettings(prev => ({ ...prev, enableCapi: e.target.checked }))}
                          className="rounded text-pink-600 bg-slate-900 border-slate-800"
                        />
                      </div>
                      <div className="space-y-2">
                        <label className="block text-slate-400 font-semibold">Conversions API Token</label>
                        <textarea
                          rows={3}
                          value={settings.metaCapiToken}
                          onChange={(e) => setSettings(prev => ({ ...prev, metaCapiToken: e.target.value }))}
                          placeholder="EAAG..."
                          className="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-slate-100 font-mono"
                        />
                      </div>
                    </div>

                    {/* Google Ads conversion tracking */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                      <div className="flex justify-between items-center border-b border-slate-800 pb-2">
                        <span className="font-bold text-slate-200 flex items-center gap-2">
                          <Globe className="text-yellow-400 h-4 w-4" /> Google Ads Conversion Tracking
                        </span>
                        <input
                          type="checkbox"
                          checked={settings.enableGads}
                          onChange={(e) => setSettings(prev => ({ ...prev, enableGads: e.target.checked }))}
                          className="rounded text-yellow-600 bg-slate-900 border-slate-800"
                        />
                      </div>
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="space-y-2">
                          <label className="block text-slate-400 font-semibold">Conversion ID (e.g., AW-1122334455)</label>
                          <input
                            type="text"
                            value={settings.gadsConversionId}
                            onChange={(e) => setSettings(prev => ({ ...prev, gadsConversionId: e.target.value }))}
                            placeholder="AW-XXXXXXXXX"
                            className="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-slate-100 font-mono"
                          />
                        </div>
                        <div className="space-y-2">
                          <label className="block text-slate-400 font-semibold">Conversion Label</label>
                          <input
                            type="text"
                            value={settings.gadsConversionLabel}
                            onChange={(e) => setSettings(prev => ({ ...prev, gadsConversionLabel: e.target.value }))}
                            placeholder="e.g. p_8aCO2y9_Y"
                            className="w-full bg-slate-900 border border-slate-800 rounded px-3 py-2 text-slate-100 font-mono"
                          />
                        </div>
                      </div>
                      <p className="text-[10px] text-slate-500 leading-normal">
                        Enhanced conversions securely hashes purchase-time customer data (e.g. email, phone) on the client before shipping to Google Ads.
                      </p>
                    </div>

                    {/* Google Consent Mode v2 */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800 space-y-4">
                      <div className="flex justify-between items-center border-b border-slate-800 pb-2">
                        <span className="font-bold text-slate-200 flex items-center gap-2">
                          <CheckCircle className="text-emerald-400 h-4 w-4" /> Google Consent Mode v2 (EEA Compliance)
                        </span>
                        <input
                          type="checkbox"
                          checked={settings.enableConsentMode}
                          onChange={(e) => setSettings(prev => ({ ...prev, enableConsentMode: e.target.checked }))}
                          className="rounded text-emerald-600 bg-slate-900 border-slate-800"
                        />
                      </div>
                      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div className="space-y-2">
                          <label className="block text-slate-400 font-semibold">ad_storage default status</label>
                          <select
                            value={settings.consentAdStorage}
                            onChange={(e) => setSettings(prev => ({ ...prev, consentAdStorage: e.target.value as 'granted' | 'denied' }))}
                            className="w-full bg-slate-950 border border-slate-800 rounded px-3 py-2 text-slate-100"
                          >
                            <option value="granted">Granted</option>
                            <option value="denied">Denied (Explicitly Opt-in required)</option>
                          </select>
                        </div>
                        <div className="space-y-2">
                          <label className="block text-slate-400 font-semibold">analytics_storage default status</label>
                          <select
                            value={settings.consentAnalyticsStorage}
                            onChange={(e) => setSettings(prev => ({ ...prev, consentAnalyticsStorage: e.target.value as 'granted' | 'denied' }))}
                            className="w-full bg-slate-950 border border-slate-800 rounded px-3 py-2 text-slate-100"
                          >
                            <option value="granted">Granted</option>
                            <option value="denied">Denied</option>
                          </select>
                        </div>
                        <div className="space-y-2">
                          <label className="block text-slate-400 font-semibold">ad_user_data default status</label>
                          <select
                            value={settings.consentAdUserData}
                            onChange={(e) => setSettings(prev => ({ ...prev, consentAdUserData: e.target.value as 'granted' | 'denied' }))}
                            className="w-full bg-slate-950 border border-slate-800 rounded px-3 py-2 text-slate-100"
                          >
                            <option value="granted">Granted</option>
                            <option value="denied">Denied</option>
                          </select>
                        </div>
                        <div className="space-y-2">
                          <label className="block text-slate-400 font-semibold">ad_personalization default status</label>
                          <select
                            value={settings.consentAdPersonalization}
                            onChange={(e) => setSettings(prev => ({ ...prev, consentAdPersonalization: e.target.value as 'granted' | 'denied' }))}
                            className="w-full bg-slate-950 border border-slate-800 rounded px-3 py-2 text-slate-100"
                          >
                            <option value="granted">Granted</option>
                            <option value="denied">Denied</option>
                          </select>
                        </div>
                      </div>
                      <p className="text-[10px] text-slate-500 leading-normal">
                        Consent Mode v2 maps user storage and ad personalization options to Google Tag Manager trigger conditions.
                      </p>
                    </div>

                  </div>

                  <div className="pt-4 border-t border-slate-800">
                    <button
                      onClick={() => {
                        addLog('settings_saved', 'settings_' + Date.now(), 'GTM DataLayer', 'Admin Settings', 0, 'Success', 'Tracking credentials stored securely in options DB. Re-calculated health check score.');
                        alert('Credentials saved successfully inside the simulated WordPress database options table!');
                      }}
                      className="bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold px-4 py-2 rounded-lg transition"
                    >
                      Save WordPress Options
                    </button>
                  </div>
                </div>
              ) : (
                
                /* Subtab Attribution Funnels Page */
                <div className="space-y-6">
                  
                  {/* Top Simulator Control Widget */}
                  <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                    <div className="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 border-b border-slate-800/60 pb-3">
                      <div>
                        <h2 className="text-sm font-bold text-white flex items-center gap-2">
                          <Compass className="text-sky-400 h-4 w-4" />
                          Interactive Traffic Source Simulator
                        </h2>
                        <p className="text-xs text-slate-400">Click a preset to simulate an incoming buyer arriving through a specific referral link or marketing campaign.</p>
                      </div>
                      
                      <button
                        onClick={() => simulateTrafficSource('Direct')}
                        className="text-[11px] bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg border border-slate-700 flex items-center gap-1.5 transition"
                      >
                        <RefreshCw className="h-3 w-3" /> Reset Session
                      </button>
                    </div>

                    {/* Presets Grid */}
                    <div className="grid grid-cols-2 md:grid-cols-6 gap-3">
                      {[
                        { key: 'Direct', label: 'Direct Traffic', desc: 'No referrer / URL type', icon: Globe, color: 'border-slate-800 hover:border-slate-600 bg-slate-950/40 text-slate-300' },
                        { key: 'Organic Search', label: 'Google Organic', desc: 'google.com search', icon: Compass, color: 'border-indigo-900/50 hover:border-indigo-800 bg-indigo-950/20 text-indigo-300' },
                        { key: 'Facebook Ads', label: 'Facebook Ads', desc: '?utm_campaign=Summer+Sale&fbclid=...', icon: Users, color: 'border-blue-900/50 hover:border-blue-800 bg-blue-950/20 text-blue-300' },
                        { key: 'Google Ads', label: 'Google Ads', desc: '?utm_campaign=Shoes+Camp&gclid=...', icon: TrendingUp, color: 'border-amber-900/50 hover:border-amber-800 bg-amber-950/20 text-amber-300' },
                        { key: 'YouTube', label: 'YouTube Referral', desc: 'youtube.com influencer video', icon: BarChart3, color: 'border-rose-900/50 hover:border-rose-800 bg-rose-950/20 text-rose-300' },
                        { key: 'TikTok', label: 'TikTok Referral', desc: 'tiktok.com viral link', icon: Activity, color: 'border-emerald-900/50 hover:border-emerald-800 bg-emerald-950/20 text-emerald-300' }
                      ].map((preset) => {
                        const IconComponent = preset.icon;
                        const isActive = trafficSource === preset.key;
                        return (
                          <button
                            key={preset.key}
                            onClick={() => simulateTrafficSource(preset.key)}
                            className={`p-3 rounded-xl border text-left transition flex flex-col justify-between gap-2 group relative ${
                              isActive 
                                ? 'bg-sky-950/80 border-sky-500 shadow-sky-950/50 ring-1 ring-sky-500 shadow-md' 
                                : preset.color
                            }`}
                          >
                            <div className="flex justify-between items-center w-full">
                              <span className="p-1 bg-slate-900/90 rounded border border-slate-800 group-hover:scale-105 transition shrink-0">
                                <IconComponent className="h-4 w-4" />
                              </span>
                              {isActive && (
                                <span className="h-2 w-2 rounded-full bg-sky-400 animate-ping absolute top-3 right-3" />
                              )}
                            </div>
                            <div>
                              <div className="font-bold text-xs leading-tight text-white">{preset.label}</div>
                              <div className="text-[9px] text-slate-500 leading-tight mt-1 truncate max-w-full">{preset.desc}</div>
                            </div>
                          </button>
                        );
                      })}
                    </div>

                    {/* Active Tracker Variables display */}
                    <div className="bg-slate-950 p-4 rounded-xl border border-slate-800/60 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs font-mono">
                      <div>
                        <div className="text-[10px] text-slate-500 font-sans font-semibold mb-1 uppercase tracking-wider">Active Visitor ID</div>
                        <div className="text-sky-400 font-bold flex items-center gap-2 truncate">
                          <span className="h-2 w-2 bg-sky-500 rounded-full"></span>
                          {currentVisitorId}
                        </div>
                      </div>
                      <div>
                        <div className="text-[10px] text-slate-500 font-sans font-semibold mb-1 uppercase tracking-wider">Cookies Stored</div>
                        <div className="text-slate-300 space-y-1 text-[10px] leading-tight">
                          <div className="truncate"><span className="text-slate-500">tc_pro_first_touch:</span> <span className="text-indigo-400 font-sans font-medium">{firstTouchSource}</span></div>
                          <div className="truncate"><span className="text-slate-500">tc_pro_last_touch:</span> <span className="text-pink-400 font-sans font-medium">{lastTouchSource}</span></div>
                        </div>
                      </div>
                      <div>
                        <div className="text-[10px] text-slate-500 font-sans font-semibold mb-1 uppercase tracking-wider">Campaign Parameters</div>
                        <div className="text-slate-300 space-y-1 text-[10px] leading-tight">
                          <div className="truncate"><span className="text-slate-500">source:</span> {utmParams.utm_source || 'none'}</div>
                          <div className="truncate"><span className="text-slate-500">campaign:</span> {utmParams.utm_campaign || 'none'}</div>
                        </div>
                      </div>
                      <div>
                        <div className="text-[10px] text-slate-500 font-sans font-semibold mb-1 uppercase tracking-wider">Click ID Payloads</div>
                        <div className="text-slate-300 space-y-1 text-[10px] leading-tight">
                          <div className="truncate text-amber-400 font-semibold">{utmParams.gclid ? `gclid: ${utmParams.gclid.slice(0, 15)}...` : ''}</div>
                          <div className="truncate text-blue-400 font-semibold">{utmParams.fbclid ? `fbclid: ${utmParams.fbclid.slice(0, 15)}...` : ''}</div>
                          {!utmParams.gclid && !utmParams.fbclid && <div className="text-slate-500 italic">No ad click ID detected</div>}
                        </div>
                      </div>
                    </div>
                  </div>

                  {/* Core KPI metrics display */}
                  <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    
                    {/* Visitors */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between relative overflow-hidden group hover:border-slate-700 transition">
                      <div className="text-xs text-slate-400 font-semibold mb-1 uppercase tracking-wider font-sans">Total Simulated Traffic</div>
                      <div className="text-3xl font-extrabold text-white font-mono mt-1">
                        {getSourceValues().reduce((sum, s) => sum + s.visitors, 0).toLocaleString()}
                      </div>
                      <div className="text-[10px] text-slate-500 mt-2 font-mono flex items-center gap-1.5">
                        <Users className="h-3 w-3 text-sky-400" /> Dynamic campaign visitors
                      </div>
                    </div>

                    {/* Conversions */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between relative overflow-hidden group hover:border-slate-700 transition">
                      <div className="text-xs text-slate-400 font-semibold mb-1 uppercase tracking-wider font-sans">Attributed Purchases</div>
                      <div className="text-3xl font-extrabold text-emerald-400 font-mono mt-1">
                        {getSourceValues().reduce((sum, s) => sum + s.purchase, 0).toLocaleString()}
                      </div>
                      <div className="text-[10px] text-slate-500 mt-2 font-mono flex items-center gap-1.5">
                        <CheckCircle className="h-3 w-3 text-emerald-400" /> Handshake deduplicated
                      </div>
                    </div>

                    {/* Conversion Rate */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between relative overflow-hidden group hover:border-slate-700 transition">
                      <div className="text-xs text-slate-400 font-semibold mb-1 uppercase tracking-wider font-sans">Attributed Conv. Rate</div>
                      <div className="text-3xl font-extrabold text-indigo-400 font-mono mt-1">
                        {(
                          (getSourceValues().reduce((sum, s) => sum + s.purchase, 0) / 
                           Math.max(1, getSourceValues().reduce((sum, s) => sum + s.visitors, 0))) * 100
                        ).toFixed(2)}%
                      </div>
                      <div className="text-[10px] text-slate-500 mt-2 font-mono flex items-center gap-1.5">
                        <TrendingUp className="h-3 w-3 text-indigo-400" /> Multi-touch verified conversions
                      </div>
                    </div>

                    {/* Store Revenue */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 flex flex-col justify-between relative overflow-hidden group hover:border-slate-700 transition">
                      <div className="text-xs text-slate-400 font-semibold mb-1 uppercase tracking-wider font-sans">Total Store Revenue</div>
                      <div className="text-3xl font-extrabold text-sky-400 font-mono mt-1">
                        ${getSourceValues().reduce((sum, s) => sum + s.revenue, 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                      </div>
                      <div className="text-[10px] text-slate-500 mt-2 font-mono flex items-center gap-1.5">
                        <BarChart3 className="h-3 w-3 text-sky-400" /> Real-time attributed conversions
                      </div>
                    </div>

                  </div>

                  {/* Waterfall Funnel Visualization Section */}
                  <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                    <div className="flex justify-between items-center border-b border-slate-800 pb-3">
                      <div>
                        <h3 className="text-sm font-bold text-slate-200">Ecommerce Conversion Funnel (GTM DataLayer & APIs)</h3>
                        <p className="text-xs text-slate-400">Visualization of visitor progression from initial landing to payment completion.</p>
                      </div>
                      <span className="text-[10px] bg-sky-950 text-sky-400 border border-sky-900 px-2.5 py-0.5 rounded font-mono font-semibold">Active Pipeline</span>
                    </div>

                    {/* Waterfall Graphic Blocks */}
                    <div className="grid grid-cols-1 md:grid-cols-5 gap-4 relative">
                      {[
                        { 
                          step: '1. Traffic Landing', 
                          count: getSourceValues().reduce((sum, s) => sum + s.visitors, 0), 
                          pct: '100%', 
                          color: 'from-sky-600/30 to-slate-900/60 border-sky-800 text-sky-300',
                          barColor: 'bg-sky-500',
                          desc: 'Ad click or direct lander load' 
                        },
                        { 
                          step: '2. Product Views', 
                          count: getSourceValues().reduce((sum, s) => sum + s.views, 0), 
                          pct: ((getSourceValues().reduce((sum, s) => sum + s.views, 0) / Math.max(1, getSourceValues().reduce((sum, s) => sum + s.visitors, 0))) * 100).toFixed(0) + '%', 
                          color: 'from-indigo-600/30 to-slate-900/60 border-indigo-800 text-indigo-300',
                          barColor: 'bg-indigo-500',
                          desc: 'view_item event trigger' 
                        },
                        { 
                          step: '3. Add To Cart', 
                          count: getSourceValues().reduce((sum, s) => sum + s.addCart, 0), 
                          pct: ((getSourceValues().reduce((sum, s) => sum + s.addCart, 0) / Math.max(1, getSourceValues().reduce((sum, s) => sum + s.views, 0))) * 100).toFixed(0) + '%', 
                          color: 'from-violet-600/30 to-slate-900/60 border-violet-800 text-violet-300',
                          barColor: 'bg-violet-500',
                          desc: 'add_to_cart event registered' 
                        },
                        { 
                          step: '4. Begin Checkout', 
                          count: getSourceValues().reduce((sum, s) => sum + s.addCart, 0), // Match begin_checkout to added to cart in simulation
                          pct: '100%', 
                          color: 'from-purple-600/30 to-slate-900/60 border-purple-800 text-purple-300',
                          barColor: 'bg-purple-500',
                          desc: 'begin_checkout initiated' 
                        },
                        { 
                          step: '5. Purchase Order', 
                          count: getSourceValues().reduce((sum, s) => sum + s.purchase, 0), 
                          pct: ((getSourceValues().reduce((sum, s) => sum + s.purchase, 0) / Math.max(1, getSourceValues().reduce((sum, s) => sum + s.addCart, 0))) * 100).toFixed(0) + '%', 
                          color: 'from-emerald-600/30 to-slate-900/60 border-emerald-800 text-emerald-300',
                          barColor: 'bg-emerald-500',
                          desc: 'purchase CAPI + tags credit' 
                        }
                      ].map((item, idx) => (
                        <div key={idx} className={`rounded-xl border p-4 bg-gradient-to-b ${item.color} flex flex-col justify-between space-y-3 shadow-sm relative group hover:scale-[1.01] transition`}>
                          <div>
                            <div className="text-[11px] font-bold uppercase tracking-wider text-slate-400">{item.step}</div>
                            <div className="text-2xl font-extrabold text-white mt-1.5 font-mono">{item.count.toLocaleString()}</div>
                          </div>
                          <div className="space-y-1.5">
                            <div className="w-full bg-slate-950/70 h-1.5 rounded-full overflow-hidden border border-slate-800">
                              <div className={`${item.barColor} h-full rounded-full`} style={{ width: item.pct }} />
                            </div>
                            <div className="flex justify-between text-[10px]">
                              <span className="text-slate-500">{item.desc}</span>
                              <span className="font-semibold text-slate-300 font-mono">{item.pct} conv</span>
                            </div>
                          </div>
                          {idx < 4 && (
                            <div className="hidden md:flex absolute -right-3.5 top-1/2 -translate-y-1/2 z-10 bg-slate-900 border border-slate-700 h-6 w-6 rounded-full items-center justify-center text-[10px] text-slate-400 font-bold shadow shadow-slate-950">
                              →
                            </div>
                          )}
                        </div>
                      ))}
                    </div>

                    {/* Aggregate calculations bar */}
                    <div className="grid grid-cols-1 md:grid-cols-3 gap-4 pt-3 border-t border-slate-800/60 text-xs text-slate-400">
                      <div className="bg-slate-950 p-3 rounded-lg border border-slate-900/50 flex justify-between items-center">
                        <span>Cart Abandonment Rate:</span>
                        <span className="font-semibold font-mono text-indigo-400">
                          {(
                            ((getSourceValues().reduce((sum, s) => sum + s.addCart, 0) - getSourceValues().reduce((sum, s) => sum + s.purchase, 0)) /
                             Math.max(1, getSourceValues().reduce((sum, s) => sum + s.addCart, 0))) * 100
                          ).toFixed(1)}%
                        </span>
                      </div>
                      <div className="bg-slate-950 p-3 rounded-lg border border-slate-900/50 flex justify-between items-center">
                        <span>Checkout Purchase Conversion Rate:</span>
                        <span className="font-semibold font-mono text-emerald-400">
                          {(
                            (getSourceValues().reduce((sum, s) => sum + s.purchase, 0) /
                             Math.max(1, getSourceValues().reduce((sum, s) => sum + s.addCart, 0))) * 100
                          ).toFixed(1)}%
                        </span>
                      </div>
                      <div className="bg-slate-950 p-3 rounded-lg border border-slate-900/50 flex justify-between items-center">
                        <span>GDPR & Consent Mode v2 Status:</span>
                        <span className="font-semibold text-sky-400 flex items-center gap-1">
                          <span className="h-1.5 w-1.5 bg-sky-500 rounded-full animate-pulse"></span>
                          Compliance Ensured
                        </span>
                      </div>
                    </div>
                  </div>

                  {/* Sources Based Funnel Report & Touch Comparison */}
                  <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    {/* Source funnel table - spans 2 columns */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4 lg:col-span-2">
                      <div>
                        <h3 className="text-sm font-bold text-slate-200">Traffic Source Channel Performance Report</h3>
                        <p className="text-xs text-slate-400">Source level conversions extracted from HTTP referrer patterns and campaign URLs.</p>
                      </div>

                      <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                          <thead>
                            <tr className="border-b border-slate-800 text-slate-400">
                              <th className="py-3 px-3 font-semibold">Traffic Channel</th>
                              <th className="py-3 px-3 font-semibold font-mono text-right">Visitors</th>
                              <th className="py-3 px-3 font-semibold font-mono text-right">Product Views</th>
                              <th className="py-3 px-3 font-semibold font-mono text-right">Cart Adds</th>
                              <th className="py-3 px-3 font-semibold font-mono text-right">Purchases</th>
                              <th className="py-3 px-3 font-semibold font-mono text-right">Conv. Rate</th>
                              <th className="py-3 px-3 font-semibold font-mono text-right text-sky-400">Revenue</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y divide-slate-800/50">
                            {(Object.entries(sourceAnalytics) as [string, any][]).map(([sourceName, metrics]) => {
                              const cr = ((metrics.purchase / Math.max(1, metrics.visitors)) * 100).toFixed(1) + '%';
                              return (
                                <tr key={sourceName} className="hover:bg-slate-800/30 transition text-slate-300">
                                  <td className="py-3 px-3 font-bold text-slate-200">{sourceName}</td>
                                  <td className="py-3 px-3 text-right font-mono">{metrics.visitors.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono text-slate-400">{metrics.views.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono text-slate-400">{metrics.addCart.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono font-semibold text-emerald-400">{metrics.purchase.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono">
                                    <span className="bg-indigo-950/50 border border-indigo-900/30 text-indigo-400 px-2 py-0.5 rounded text-[10px]">
                                      {cr}
                                    </span>
                                  </td>
                                  <td className="py-3 px-3 text-right font-mono font-bold text-sky-400">${metrics.revenue.toLocaleString(undefined, { minimumFractionDigits: 0 })}</td>
                                </tr>
                              );
                            })}
                          </tbody>
                        </table>
                      </div>
                    </div>

                    {/* Attribution touch model comparisons */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                      <div>
                        <h3 className="text-sm font-bold text-slate-200">First-Touch vs Last-Touch Comparison</h3>
                        <p className="text-xs text-slate-400">Compare campaign attribution differences on initial brand discovery vs conversion touchpoints.</p>
                      </div>

                      <div className="space-y-4 text-xs">
                        {[
                          { channel: 'Facebook Ads', first: '45%', last: '25%', color: 'from-blue-600 to-indigo-600' },
                          { channel: 'Organic Search', first: '20%', last: '35%', color: 'from-indigo-600 to-violet-600' },
                          { channel: 'Google Ads', first: '15%', last: '25%', color: 'from-amber-600 to-yellow-600' },
                          { channel: 'Direct Traffic', first: '10%', last: '10%', color: 'from-slate-600 to-slate-500' },
                          { channel: 'Social/Other', first: '10%', last: '5%', color: 'from-rose-600 to-pink-600' }
                        ].map((touch, idx) => (
                          <div key={idx} className="bg-slate-950 p-3.5 rounded-xl border border-slate-800/80 space-y-2">
                            <div className="flex justify-between items-center">
                              <span className="font-bold text-slate-200">{touch.channel}</span>
                              <span className="text-[10px] bg-slate-900 text-slate-400 px-1.5 py-0.5 rounded font-mono">Channel ROI</span>
                            </div>
                            <div className="grid grid-cols-2 gap-2 text-[10px]">
                              <div>
                                <span className="text-slate-500">First Discovery:</span>
                                <div className="text-indigo-400 font-bold font-mono text-xs mt-0.5">{touch.first}</div>
                              </div>
                              <div>
                                <span className="text-slate-500">Last Conversion:</span>
                                <div className="text-pink-400 font-bold font-mono text-xs mt-0.5">{touch.last}</div>
                              </div>
                            </div>
                            <div className="w-full bg-slate-900 h-1.5 rounded-full overflow-hidden flex gap-0.5">
                              <div className="bg-indigo-500 h-full rounded-l" style={{ width: touch.first }} />
                              <div className="bg-pink-500 h-full rounded-r" style={{ width: touch.last }} />
                            </div>
                          </div>
                        ))}
                      </div>
                    </div>

                  </div>

                  {/* Product Performance Section & Visitor Journey Tracer */}
                  <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    {/* Product Performance table - spans 2 columns */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4 lg:col-span-2">
                      <div>
                        <h3 className="text-sm font-bold text-slate-200">Product Level Ecommerce Performance</h3>
                        <p className="text-xs text-slate-400">Identifies high interest products, listing catalog views, cart additions, and sales metrics.</p>
                      </div>

                      <div className="overflow-x-auto">
                        <table className="w-full text-left text-xs">
                          <thead>
                            <tr className="border-b border-slate-800 text-slate-400">
                              <th className="py-3 px-3 font-semibold">Product Name</th>
                              <th className="py-3 px-3 font-semibold text-right">Detail Views</th>
                              <th className="py-3 px-3 text-right font-semibold">Cart Additions</th>
                              <th className="py-3 px-3 text-right font-semibold text-emerald-400">Purchased Units</th>
                              <th className="py-3 px-3 text-right font-semibold text-slate-400">Cart-to-Detail</th>
                              <th className="py-3 px-3 text-right font-semibold text-slate-400">Purchase-to-Detail</th>
                            </tr>
                          </thead>
                          <tbody className="divide-y divide-slate-800/50">
                            {DEMO_PRODUCTS.map((prod) => {
                              const views = productAnalytics[prod.id]?.views || 1;
                              const cartAdds = productAnalytics[prod.id]?.addCart || 0;
                              const purchases = productAnalytics[prod.id]?.purchase || 0;
                              const cartToDetail = ((cartAdds / Math.max(1, views)) * 100).toFixed(1) + '%';
                              const purchaseToDetail = ((purchases / Math.max(1, views)) * 100).toFixed(1) + '%';

                              return (
                                <tr key={prod.id} className="hover:bg-slate-800/30 transition text-slate-300">
                                  <td className="py-3 px-3 font-semibold text-slate-200 flex items-center gap-2">
                                    <img src={prod.image} className="w-6 h-6 rounded object-cover border border-slate-800" />
                                    <span className="truncate max-w-[180px]">{prod.name}</span>
                                  </td>
                                  <td className="py-3 px-3 text-right font-mono">{views.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono text-indigo-400">{cartAdds.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono font-bold text-emerald-400">{purchases.toLocaleString()}</td>
                                  <td className="py-3 px-3 text-right font-mono text-slate-400">{cartToDetail}</td>
                                  <td className="py-3 px-3 text-right font-mono text-slate-400">{purchaseToDetail}</td>
                                </tr>
                              );
                            })}
                          </tbody>
                        </table>
                      </div>
                    </div>

                    {/* Customer journey visual log feed */}
                    <div className="bg-slate-900 border border-slate-800 rounded-xl p-5 space-y-4">
                      <div>
                        <h3 className="text-sm font-bold text-slate-200">Visitor Journey Logs</h3>
                        <p className="text-xs text-slate-400">Real-time anonymous tracking of sequence paths that lead to cart conversion checkout.</p>
                      </div>

                      {/* Timeline content split */}
                      <div className="space-y-4 text-xs">
                        
                        {/* Current Journey Active Session */}
                        <div className="bg-slate-950 p-3.5 rounded-xl border border-sky-900/30">
                          <div className="flex justify-between items-center border-b border-slate-800 pb-2 mb-2">
                            <span className="font-bold text-white flex items-center gap-1.5 text-[11px]">
                              <span className="h-1.5 w-1.5 bg-sky-500 rounded-full animate-ping"></span>
                              Active Session Journey
                            </span>
                            <span className="text-[9px] font-mono text-sky-400">{currentVisitorId}</span>
                          </div>

                          <div className="space-y-2 max-h-[160px] overflow-y-auto pr-1">
                            {currentJourneySteps.map((step, sIdx) => (
                              <div key={sIdx} className="flex gap-2 relative">
                                {sIdx < currentJourneySteps.length - 1 && (
                                  <div className="absolute left-1.5 top-3.5 bottom-0 border-l border-slate-800 w-px" />
                                )}
                                <div className="h-3 w-3 bg-sky-500/20 border border-sky-500 rounded-full shrink-0 mt-0.5" />
                                <div>
                                  <div className="font-semibold text-slate-200 text-[11px] leading-tight flex justify-between gap-2">
                                    <span>{step.label}</span>
                                    <span className="text-[8px] text-slate-500 font-normal">{step.timestamp}</span>
                                  </div>
                                  <p className="text-[10px] text-slate-400 leading-tight mt-0.5">{step.description}</p>
                                </div>
                              </div>
                            ))}
                          </div>
                        </div>

                        {/* Historic Completed Purchases Journeys */}
                        <div className="space-y-2">
                          <div className="text-[10px] uppercase font-bold tracking-wider text-slate-500">Historical Converted Journeys</div>
                          
                          <div className="space-y-2 max-h-[180px] overflow-y-auto pr-1">
                            {historicJourneys.map((hj, hIdx) => (
                              <div key={hj.id} className="bg-slate-950 p-2.5 rounded-lg border border-slate-800 space-y-1.5">
                                <div className="flex justify-between items-center text-[10px]">
                                  <span className="font-bold text-slate-300 font-mono text-[9px]">{hj.visitorId}</span>
                                  <span className="font-extrabold text-emerald-400 font-mono">${hj.purchaseAmount?.toFixed(2)}</span>
                                </div>
                                <div className="text-[9px] text-slate-400 flex flex-wrap gap-x-2 text-slate-500 leading-none">
                                  <span>First Discovery: <strong className="text-indigo-400">{hj.firstTouch}</strong></span>
                                  <span>•</span>
                                  <span>Closing conversion: <strong className="text-pink-400">{hj.lastTouch}</strong></span>
                                </div>
                                <div className="flex gap-1 overflow-x-auto py-0.5 no-scrollbar text-[9px]">
                                  {hj.steps.map((st, stIdx) => (
                                    <span key={stIdx} className="bg-slate-900 border border-slate-800 text-slate-400 px-1.5 py-0.5 rounded shrink-0 leading-none" title={st.description}>
                                      {st.label}
                                    </span>
                                  ))}
                                </div>
                              </div>
                            ))}
                          </div>
                        </div>

                      </div>
                    </div>

                  </div>

                </div>
              )}

            </div>
          </div>
        )}

        {/* TAB 3: SOURCE CODE EXPLORER */}
        {activeTab === 'code-explorer' && (
          <div className="grow flex overflow-hidden">
            
            {/* Left list of modular files */}
            <div className="w-80 bg-slate-950 border-r border-slate-800 p-4 shrink-0 flex flex-col gap-4 overflow-y-auto">
              <div className="space-y-1">
                <div className="text-[10px] uppercase font-bold tracking-wider text-slate-500 font-mono mb-2">
                  TrackCommerce Pro Directory
                </div>
                {pluginFiles.map((file) => (
                  <button
                    key={file.path}
                    onClick={() => {
                      setSelectedFile(file);
                      setCopiedFile(false);
                      setCopiedCodeLine(false);
                    }}
                    className={`w-full text-left p-2.5 rounded-lg text-xs transition flex flex-col gap-1 ${
                      selectedFile.path === file.path 
                        ? 'bg-sky-950 border border-sky-800 text-sky-400' 
                        : 'border border-transparent text-slate-300 hover:bg-slate-900'
                    }`}
                  >
                    <div className="font-mono font-bold flex items-center gap-2 truncate">
                      <FileCode2 className="h-3.5 w-3.5 shrink-0" />
                      {file.name}
                    </div>
                    <div className="text-[10px] text-slate-500 leading-normal truncate-2-lines line-clamp-2">
                      {file.description}
                    </div>
                  </button>
                ))}
              </div>

              <div className="bg-slate-900 border border-slate-800 rounded-xl p-4 mt-auto">
                <h4 className="text-xs font-bold text-slate-200 mb-2 flex items-center gap-1.5">
                  <Download className="h-4 w-4 text-emerald-400" /> Export workspace
                </h4>
                <p className="text-[11px] text-slate-400 leading-relaxed mb-3">
                  This entire WordPress plugin repository has been generated on the server workspace in the background!
                </p>
                <div className="text-[10px] bg-slate-950 p-2.5 rounded font-mono text-slate-500">
                  📁 trackcommerce-pro/
                </div>
              </div>
            </div>

            {/* Right code content viewer */}
            <div className="grow p-6 overflow-y-auto bg-slate-900/40 flex flex-col">
              <div className="bg-slate-950 border border-slate-800 rounded-xl flex flex-col grow shadow-xl overflow-hidden">
                
                {/* Header details bar */}
                <div className="bg-slate-950/80 border-b border-slate-800 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shrink-0">
                  <div>
                    <span className="text-[10px] font-mono font-semibold bg-sky-950 text-sky-400 px-2.5 py-1 rounded border border-sky-800/80">
                      {selectedFile.path}
                    </span>
                    <h3 className="text-base font-bold text-white mt-2 flex items-center gap-2">
                      {selectedFile.name}
                    </h3>
                    <p className="text-xs text-slate-400 mt-1">{selectedFile.description}</p>
                  </div>

                  <div className="flex gap-2 self-start sm:self-center shrink-0">
                    <button
                      onClick={() => copyToClipboard(selectedFile.path, true)}
                      className="bg-slate-900 hover:bg-slate-800 text-slate-300 text-xs px-3 py-1.5 rounded-lg border border-slate-800 flex items-center gap-1.5 transition"
                    >
                      {copiedFile ? <Check className="h-3.5 w-3.5 text-emerald-400" /> : <Copy className="h-3.5 w-3.5" />}
                      {copiedFile ? 'Copied path!' : 'Copy path'}
                    </button>
                    <button
                      onClick={() => copyToClipboard(selectedFile.content, false)}
                      className="bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold px-4 py-1.5 rounded-lg flex items-center gap-1.5 shadow transition"
                    >
                      {copiedCodeLine ? <Check className="h-3.5 w-3.5 text-white" /> : <Download className="h-3.5 w-3.5" />}
                      {copiedCodeLine ? 'Copied code!' : 'Copy source code'}
                    </button>
                  </div>
                </div>

                {/* Actual code scrollable canvas */}
                <div className="grow p-5 font-mono text-[11px] leading-relaxed text-slate-300 overflow-y-auto max-h-[calc(100vh-320px)] bg-slate-950/20">
                  <pre className="whitespace-pre-wrap">{selectedFile.content}</pre>
                </div>

                {/* Footer instructions box */}
                <div className="bg-slate-950 border-t border-slate-800 px-5 py-4 shrink-0 text-xs text-slate-400 flex items-center justify-between">
                  <div className="flex items-center gap-2">
                    <ShieldAlert className="h-4 w-4 text-sky-400 shrink-0" />
                    <span>How to load: Zip the <b>trackcommerce-pro/</b> root directory and upload it directly inside WordPress plugins area.</span>
                  </div>
                  <span className="text-[10px] font-mono text-slate-600">v1.0.0 (Core MVP Stable)</span>
                </div>

              </div>
            </div>

          </div>
        )}

      </main>

      {/* Checkout Modal / Overlay Simulator */}
      {isCheckingOut && (
        <div className="fixed inset-0 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4 z-50">
          <div className="bg-slate-900 border border-slate-800 rounded-2xl max-w-lg w-full overflow-hidden shadow-2xl flex flex-col">
            <div className="bg-slate-950 border-b border-slate-800 px-6 py-4 flex justify-between items-center">
              <h3 className="text-sm font-bold text-white flex items-center gap-2">
                <ShoppingBag className="text-emerald-500" /> WooCommerce Checkout Simulator
              </h3>
              <button
                onClick={() => setIsCheckingOut(false)}
                className="text-slate-500 hover:text-slate-300 font-bold"
              >
                ✕
              </button>
            </div>

            <div className="p-6 overflow-y-auto max-h-[70vh] space-y-4 text-xs">
              
              <div className="bg-slate-950 p-4 rounded-xl border border-slate-800/80 space-y-2">
                <div className="font-bold text-slate-200">Order Summary:</div>
                {cart.map(item => (
                  <div key={item.product.id} className="flex justify-between text-slate-300">
                    <span>{item.product.name} (Qty: {item.quantity})</span>
                    <span>${(item.product.price * item.quantity).toFixed(2)}</span>
                  </div>
                ))}
                <div className="border-t border-slate-800 pt-2 flex justify-between text-slate-300 font-semibold">
                  <span>Shipping:</span>
                  <span>$15.00</span>
                </div>
                <div className="flex justify-between text-white font-bold text-sm pt-1">
                  <span>Order Total:</span>
                  <span>
                    ${(cart.reduce((sum, item) => sum + item.product.price * item.quantity, 0) + 15.00).toFixed(2)}
                  </span>
                </div>
              </div>

              {/* Billing Info Form (required for Meta CAPI Hashing demonstration) */}
              <div className="space-y-3">
                <div className="font-bold text-slate-200">Billing details (Secure CAPI Hash demo parameters):</div>
                
                <div className="grid grid-cols-2 gap-3">
                  <div className="space-y-1">
                    <label className="text-slate-400">First Name</label>
                    <input
                      type="text"
                      value={billing.firstName}
                      onChange={(e) => setBilling(prev => ({ ...prev, firstName: e.target.value }))}
                      className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                    />
                  </div>
                  <div className="space-y-1">
                    <label className="text-slate-400">Last Name</label>
                    <input
                      type="text"
                      value={billing.lastName}
                      onChange={(e) => setBilling(prev => ({ ...prev, lastName: e.target.value }))}
                      className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                    />
                  </div>
                </div>

                <div className="space-y-1">
                  <label className="text-slate-400">Email Address</label>
                  <input
                    type="email"
                    value={billing.email}
                    onChange={(e) => setBilling(prev => ({ ...prev, email: e.target.value }))}
                    className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                  />
                </div>

                <div className="space-y-1">
                  <label className="text-slate-400">Phone number</label>
                  <input
                    type="text"
                    value={billing.phone}
                    onChange={(e) => setBilling(prev => ({ ...prev, phone: e.target.value }))}
                    className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                  />
                </div>

                <div className="grid grid-cols-3 gap-2">
                  <div className="space-y-1">
                    <label className="text-slate-400">City</label>
                    <input
                      type="text"
                      value={billing.city}
                      onChange={(e) => setBilling(prev => ({ ...prev, city: e.target.value }))}
                      className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                    />
                  </div>
                  <div className="space-y-1">
                    <label className="text-slate-400">Zip/Postal</label>
                    <input
                      type="text"
                      value={billing.postcode}
                      onChange={(e) => setBilling(prev => ({ ...prev, postcode: e.target.value }))}
                      className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                    />
                  </div>
                  <div className="space-y-1">
                    <label className="text-slate-400">Country</label>
                    <input
                      type="text"
                      value={billing.country}
                      onChange={(e) => setBilling(prev => ({ ...prev, country: e.target.value }))}
                      className="w-full bg-slate-950 border border-slate-800 rounded px-2.5 py-1.5 text-slate-200"
                    />
                  </div>
                </div>

                <div className="bg-sky-950/20 border border-sky-900/40 p-3 rounded-lg text-sky-400 text-[10px] leading-relaxed">
                  ℹ Meta Conversions API guidelines mandate hashing this billing metadata using SHA-256 before transferring to Graph endpoints. The plugin automates this process natively in <code>class-meta-capi.php</code>.
                </div>
              </div>

            </div>

            <div className="bg-slate-950 px-6 py-4 border-t border-slate-800 flex justify-end gap-2">
              <button
                onClick={() => setIsCheckingOut(false)}
                className="bg-slate-900 hover:bg-slate-800 text-slate-300 text-xs px-4 py-2 rounded-lg border border-slate-800 transition"
              >
                Back to Cart
              </button>
              <button
                onClick={handlePlaceOrder}
                className="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-5 py-2 rounded-lg transition"
              >
                Place Order (Fires Purchase Telemetry)
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Footer copyright metrics info */}
      <footer className="bg-slate-950 border-t border-slate-800 py-3 px-6 text-xs text-slate-500 flex flex-col md:flex-row justify-between items-center gap-3 shrink-0">
        <div className="flex items-center gap-2">
          <span>Created with</span> <Heart className="h-3 w-3 text-rose-500 fill-rose-500" /> <span>by Google AI Studio Code Agent</span>
        </div>
        <div className="flex items-center gap-3">
          <span>WP Standard: Fully Compliant</span>
          <span>●</span>
          <span>WooCommerce: Standard Hooks Only</span>
        </div>
      </footer>

    </div>
  );
}
