-- ==============================================================================
-- INYECCIÓN DE THREAT INTELLIGENCE GLOBAL EN VERITAS_DB
-- ==============================================================================
USE `veritas_db`;

-- 1. POBLAR LISTA BLANCA DE MARCAS INTERNACIONALES (marcas_blancas)
INSERT IGNORE INTO `marcas_blancas` (`nombre`, `dominio_oficial`, `patron_phishing`) VALUES
('Google Workspace', 'google.com', 'google|gmail|workspace|drive|security-alert'),
('Microsoft 365', 'microsoft.com', 'microsoft|office365|outlook|onedrive|sharepoint|quarantine'),
('Apple iCloud', 'apple.com', 'apple|icloud|appleid|findmy|itunes'),
('Amazon / AWS', 'amazon.com', 'amazon|prime|aws|order-update|refund'),
('PayPal', 'paypal.com', 'paypal|resolution|dispute|unauthorized|wallet'),
('Stripe', 'stripe.com', 'stripe|merchant|payout|chargeback'),
('Meta / Facebook', 'meta.com', 'meta|facebook|instagram|whatsapp|community-guidelines'),
('LinkedIn', 'linkedin.com', 'linkedin|inmail|invitation|profile-view'),
('Netflix', 'netflix.com', 'netflix|membership|billing-card|streaming'),
('Spotify', 'spotify.com', 'spotify|premium|billing-update'),
('Steam Valve', 'steampowered.com', 'steam|steamguard|trade-offer|community-ban'),
('Adobe Creative Cloud', 'adobe.com', 'adobe|creativecloud|acrobat|photoshop'),
('Dropbox', 'dropbox.com', 'dropbox|document-shared|storage-full'),
('DHL Express', 'dhl.com', 'dhl|express|tracking|customs-duty|parcel'),
('FedEx', 'fedex.com', 'fedex|tracking|delivery-exception|redelivery'),
('UPS Global', 'ups.com', 'ups|shipping-notice|import-fee'),
('Chase Bank', 'chase.com', 'chase|jpmorgan|wire-transfer|debit-card'),
('Bank of America', 'bankofamerica.com', 'bankofamerica|bofa|passcode|urgent-notice'),
('Wells Fargo', 'wellsfargo.com', 'wellsfargo|temporary-hold|card-pin'),
('Santander', 'santander.com', 'santander|clave-bloqueada|firma-digital'),
('Binance', 'binance.com', 'binance|withdrawal|anti-phishing|kyc'),
('Coinbase', 'coinbase.com', 'coinbase|authorized-withdrawal|wallet-frozen'),
('DocuSign', 'docusign.com', 'docusign|review-sign|invoice-sign'),
('Zoom Video', 'zoom.us', 'zoom|meeting-invite|voicemail-waiting'),
('DIAN Colombia', 'dian.gov.co', 'dian|embargo|mandamiento|cobro-coactivo|rut'),
('Bancolombia', 'bancolombia.com', 'bancolombia|sucursal-virtual|clave-dinamica|transferencia');

-- 2. POBLAR LISTA NEGRA DE DOMINIOS DE PHISHING INTERNACIONALES (dominios_bloqueados)
INSERT IGNORE INTO `dominios_bloqueados` (`dominio`, `motivo`) VALUES
('paypa1-security-verification.xyz', 'Suplantación de PayPal - Cosecha de credenciales bancarias'),
('paypal-resolution-center.online', 'Suplantación de PayPal - Robo de tarjetas bajo aviso de disputa'),
('login-microsoft-online-verify.top', 'Suplantación de Microsoft 365 - Ataque de cosecha de contraseñas O365'),
('outlook-storage-quarantine.site', 'Suplantación de Microsoft 365 - Falsa bandeja llena'),
('appleid-support-icloud.live', 'Suplantación de Apple iCloud - Robo de credenciales y bypass 2FA'),
('icloud-security-alert-center.cc', 'Suplantación de Apple - Falsa alerta de compra no autorizada'),
('amazon-prime-billing-update.xyz', 'Suplantación de Amazon - Formulario de robo de tarjetas'),
('order-amazon-security-hold.shop', 'Suplantación de Amazon - Pedido falso para capturar datos'),
('netflix-update-billing-card.top', 'Suplantación de Netflix - Phishing bancario por cuenta suspendida'),
('netflix-membership-onhold.live', 'Suplantación de Netflix - Cosecha de CVV y tarjetas'),
('dhl-parcel-customs-fee.online', 'Suplantación de DHL - Cobro de falsas tasas aduaneras'),
('dhl-express-tracking-delivery.site', 'Suplantación de DHL - Descarga de troyano disfrazado de guía PDF'),
('fedex-tracking-redelivery.xyz', 'Suplantación de FedEx - Estafa de pago por reprogramación'),
('ups-shipping-exception-notice.top', 'Suplantación de UPS - Phishing de tarjeta por entrega fallida'),
('binance-security-withdrawal-alert.cc', 'Suplantación de Binance - Robo de frases semilla y fondos crypto'),
('coinbase-support-kyc-verify.vip', 'Suplantación de Coinbase - Falsificación de proceso KYC'),
('chase-online-secure-auth.xyz', 'Suplantación de Chase Bank - Robo de usuario y clave'),
('bofa-protect-alert-update.online', 'Suplantación de Bank of America - Intercepción de códigos SMS'),
('dian-coactivo-colombia.xyz', 'Suplantación de DIAN - Falso mandamiento de pago y citación con malware'),
('notificaciones-embargos@dian-coactivo-colombia.xyz', 'Remitente fraudulento DIAN - Campañas masivas de spoofing'),
('portal-bancolombia-alerta.com', 'Suplantación de Bancolombia - Clon de sucursal virtual');
