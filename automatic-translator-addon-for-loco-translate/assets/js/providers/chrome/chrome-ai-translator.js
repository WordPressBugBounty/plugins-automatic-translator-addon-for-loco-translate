class ChromeAiTranslator {
    // Static method to create an instance of ChromeAiTranslator and return extra data
    static Object = (options) => {
        const selfObject = new this(options);
        return selfObject.extraData();
    };

    /**
     * Detect the real browser brand via userAgentData brands.
     *
     * @returns {'Chrome'|'Edge'|'Other'}
     */
    static getBrowserType = () => {
            let type='Other';
            if(navigator && navigator.userAgentData && navigator.userAgentData.brands){
                navigator.userAgentData.brands.forEach(data=>{
                if(data.brand === 'Google Chrome'){
                    type='Chrome';
                }else if(data.brand === 'Microsoft Edge'){
                    type='Edge';
                }
                });
            }else{
                if(navigator.userAgent.includes('Edg')){
                    type='Edge';
                }else if(window.hasOwnProperty('chrome')){
                    type='Chrome';
                }
            }
            return type;
    }

    // Detect Edge (Translator API is available on Edge 148+).
    static isEdge = () => ChromeAiTranslator.getBrowserType() === 'Edge';

    // Minimum Edge version that ships the on-device Translator API.
    static MIN_EDGE_VERSION = 148;

    /**
     * Parse the major Edge version from the user agent (Edg/, EdgA/, EdgiOS/).
     * @returns {number|null} Major version number, or null if not Edge / unparseable.
     */
    static getEdgeMajorVersion = () => {
        const match = (navigator.userAgent || '').match(/Edg(?:A|iOS)?\/(\d+)/);
        return match ? parseInt(match[1], 10) : null;
    }

    // Internal settings/flags URL scheme for the current browser (edge:// on Edge, otherwise chrome://).
    static browserScheme = () => ChromeAiTranslator.isEdge() ? 'edge' : 'chrome';

    // Display name for the current Chromium browser.
    static browserName = () => {
        const type = ChromeAiTranslator.getBrowserType();
        if (type === 'Edge') {
            return 'Edge';
        }
        if (type === 'Chrome') {
            return 'Chrome';
        }
        return 'Chrome';
    }

    /**
     * Notice shown when Edge is older than the version that includes the on-device Translator API.
     *
     * @param {number|null} currentVersion
     * @returns {jQuery}
     */
    static outdatedEdgeNotice = (currentVersion = null) => {
        const versionText = currentVersion ? ` (you are on version <strong>${currentVersion}</strong>)` : '';
        return jQuery(`<span style="color: #ff4646; display: inline-block;">
            <strong>Important Notice:</strong>
            <ol>
                <li>Edge Built-in AI translation requires <strong>Microsoft Edge ${ChromeAiTranslator.MIN_EDGE_VERSION} or later</strong>${versionText}.</li>
                <li>The on-device Translator API is not available in older Edge versions.</li>
                <li>Please update Microsoft Edge to the latest version, then reload this page.</li>
                <li>You can check for updates in Edge via <strong>Settings &gt; About Microsoft Edge</strong>, or visit <a href="https://www.microsoft.com/edge" target="_blank" rel="noopener">microsoft.com/edge</a>.</li>
            </ol>
            <div style="text-align: right;">
                <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
            </div>
        </span>`);
    }

    /**
     * Notice shown when the Translator API cannot run because the browser is not Chromium.
     * Pass forEdge=true to show the Edge Built-in AI wording.
     *
     * @param {boolean} forEdge
     * @returns {jQuery}
     */
    static unsupportedBrowserNotice = (forEdge = false) => {
        if (forEdge) {
            return jQuery(`<span style="color: #ff4646; display: inline-block;">
                <strong>Important Notice:</strong>
                <ol>
                    <li>The Translator API, which leverages on-device AI models, is designed specifically for use with Microsoft Edge.</li>
                    <li>For comprehensive information about Edge built-in AI translation, <a href="https://microsoftedge.github.io/Demos/built-in-ai/playgrounds/translator-api/" target="_blank" rel="noopener">open the Edge Translator API playground</a>.</li>
                </ol>
                <p>Please ensure you are using the Microsoft Edge browser for optimal performance and compatibility.</p>
                <div style="text-align: right;">
                    <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                </div>
            </span>`);
        }

        return jQuery(`<span style="color: #ff4646; display: inline-block;">
            <strong>Important Notice:</strong>
            <ol>
                <li>The Translator API, which leverages on-device AI models, is designed specifically for use with Google Chrome.</li>
                <li>For comprehensive information about the Translator API, <a href="https://developer.chrome.com/docs/ai/translator-api" target="_blank">click here</a>.</li>
            </ol>
            <p>Please ensure you are using the Google Chrome browser for optimal performance and compatibility.</p>
            <div style="text-align: right;">
                <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
            </div>
        </span>`);
    }

    // Constructor to initialize the translator with options
    constructor(options) {
        this.btnSelector = options.btnSelector || false; // Selector for the button that triggers translation
        this.btnClass = options.btnClass || false; // Class for the button
        this.btnText = options.btnText || `Translate To ${options.targetLanguageLabel}`; // Text for the button
        this.stringSelector = options.stringSelector || false; // Selector for the elements containing strings to translate
        this.progressBarSelector = options.progressBarSelector || false; // Selector for the progress bar element
        this.onStartTranslationProcess = options.onStartTranslationProcess || (() => { }); // Callback for when translation starts
        this.onComplete = options.onComplete || (() => { }); // Callback for when translation completes
        this.onLanguageError = options.onLanguageError || (() => { }); // Callback for language errors
        this.onBeforeTranslate = options.onBeforeTranslate || (() => { }); // Callback for before translation
        this.onAfterTranslate = options.onAfterTranslate || (() => { }); // Callback for after translation
        this.onStopTranslation = options.onStopTranslation || (() => { });
        this.sourceLanguage = options.sourceLanguage || "en"; // Default source language
        this.targetLanguage = options.targetLanguage || "hi"; // Default target language
        this.targetLanguageLabel = options.targetLanguageLabel || "Hindi"; // Label for the target language
        this.sourceLanguageLabel = options.sourceLanguageLabel || "English"; // Label for the source language
    }

    static supportedLanguages = [
        'en', 'es', 'ja', 'ar', 'de', 'bn', 'fr', 'hi', 'it', 'ko',
        'nl', 'pl', 'pt', 'ru', 'th', 'tr', 'vi', 'zh-hant', 'bg',
        'cs', 'da', 'el', 'fi', 'hr', 'hu', 'id', 'lt', 'ro', 'sk',
        'sl', 'sv', 'uk', 'kn', 'ta', 'te', 'mr', 'zh', 'iw', 'no'
    ];

    static edgeOnlyLanguages = [
        'nb', 'af', 'is', 'fo', 'lb', 'pt-pt', 'ca', 'gl', 'oc', 'la',
        'bs', 'dsb', 'hsb', 'sr-latn', 'be', 'mk', 'sr-cyrl', 'kk',
        'ky', 'tg', 'tt', 'mn-cyrl', 'ba', 'ce', 'cv', 'zh-hans',
        'lzh', 'yue', 'gu', 'ml', 'ur', 'as', 'or', 'pa', 'ne', 'si',
        'my', 'dv', 'awa', 'bho', 'brx', 'doi', 'gom', 'hne', 'kha',
        'lus', 'mag', 'mai', 'mni', 'sat', 'ms', 'km', 'lo', 'jv',
        'su', 'ceb', 'fil', 'mi', 'fj', 'haw', 'sm', 'to', 'ty',
        'tet', 'fa', 'he', 'ps', 'prs', 'ku', 'ks', 'sd', 'ug',
        'ha', 'ig', 'yo', 'zu', 'xh', 'sw', 'sn', 'st', 'tn', 'nso',
        'run', 'rw', 'ln', 'mg', 'so', 'am', 'ti', 'nya', 'et', 'lv',
        'mt', 'eu', 'cy', 'ga', 'sq', 'hy', 'ka', 'az', 'uz', 'tk',
        'bo', 'dzo', 'fr-ca', 'ht', 'ikt', 'iu-latn', 'iu', 'kmr',
        'lug', 'luo', 'mn-mong', 'mww', 'otq', 'sa', 'tlh-latn', 'yua'
    ];

    // Method to check language support and return relevant data
    extraData = async () => {
        // Check if the language is supported
        const langSupportedStatus = await ChromeAiTranslator.languageSupportedStatus(this.sourceLanguage, this.targetLanguage, this.targetLanguageLabel, this.sourceLanguageLabel);

        if (langSupportedStatus !== true) {
            this.onLanguageError(langSupportedStatus); // Handle language error
            return {}; // Return empty object if language is not supported
        }

        this.defaultLang = this.targetLanguage; // Set default language

        // Return methods for translation control
        return {
            continueTranslation: this.continueTranslation,
            stopTranslation: this.stopTranslation,
            startTranslation: this.startTranslation,
            reInit: this.reInit,
            init: this.init
        };
    }

    /**
     * Checks if the specified source and target languages are supported by the Local Translator AI modal.
     * 
     * @param {string} sourceLanguage - The language code for the source language (e.g., "en" for English).
     * @param {string} targetLanguage - The language code for the target language (e.g., "hi" for Hindi).
     * @param {string} targetLanguageLabel - The label for the target language (e.g., "Hindi").
     * @returns {Promise<boolean|jQuery>} - Returns true if the languages are supported, or a jQuery message if not.
     */
    static languageSupportedStatus = async (sourceLanguage, targetLanguage, targetLanguageLabel, sourceLanguageLabel) => {
        let supportedLanguages = ChromeAiTranslator.supportedLanguages;
        const safeBrowser = window.location.protocol === 'https:';
        const browserContentSecure=window.isSecureContext;
        const scheme = ChromeAiTranslator.browserScheme();
        const browserName = ChromeAiTranslator.browserName();
        const isEdge = ChromeAiTranslator.isEdge();

        if (isEdge) {
            supportedLanguages = [...supportedLanguages, ...ChromeAiTranslator.edgeOnlyLanguages];
        }

        // Translator API playground where they can test a language. Chrome behavior is left exactly as-is.
        const edgeLangRef = `<a href="https://microsoftedge.github.io/Demos/built-in-ai/playgrounds/translator-api/" target="_blank" rel="noopener"><strong style="color: #2271b1;">test your language on the Edge Translator API playground</strong></a>`;

        // Only real Google Chrome / Microsoft Edge ship the Translator API (not Brave/Opera/etc.).
        const browserType = ChromeAiTranslator.getBrowserType();
        const isChromiumBrowser = browserType === 'Chrome' || browserType === 'Edge';

        if (!isChromiumBrowser) {
            // Marker notice — handleDisabledMessage swaps in Chrome- or Edge-specific copy on click.
            return ChromeAiTranslator.unsupportedBrowserNotice(false).attr('data-atlt-unsupported-browser', '1');
        }

        // Edge Built-in AI (Translator API) requires Edge 148+.
        if (isEdge) {
            const edgeVersion = ChromeAiTranslator.getEdgeMajorVersion();
            if (edgeVersion !== null && edgeVersion < ChromeAiTranslator.MIN_EDGE_VERSION) {
                return ChromeAiTranslator.outdatedEdgeNotice(edgeVersion);
            }
        }

        if (!('translation' in self && 'createTranslator' in self.translation) && !('ai' in self && 'translator' in self.ai ) && !("Translator" in self && "create" in self.Translator) && !safeBrowser && !browserContentSecure) {
            const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                <strong>Important Notice:</strong>
                <ol>
                    <li>
                        The Translator API is not functioning due to an insecure connection.
                    </li>
                    <li>
                        Please switch to a secure connection (HTTPS) or add this URL to the list of insecure origins treated as secure by visiting 
                        <span data-clipboard-text="${scheme}://flags/#unsafely-treat-insecure-origin-as-secure" target="_blank" class="chrome-ai-translator-flags">
                            <strong  style="color: #2271b1;">
                                 ${scheme}://flags/#unsafely-treat-insecure-origin-as-secure ${ChromeAiTranslator.svgIcons('copy')}
                            </strong>
                        </span>.
                        Click on the URL to copy it, then open a new window and paste this URL to access the settings.
                    </li>
                </ol>
                <div style="text-align: right;">
                    <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                </div>
            </span>`);
            return message;
        }

        // Check if the translation API is available
        if (!('translation' in self && 'createTranslator' in self.translation) && !('ai' in self && 'translator' in self.ai ) && !("Translator" in self && "create" in self.Translator)) {
            const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                <h4>Steps to Enable the Translator AI Modal:</h4>
                <ol>
                    <li>Open this URL in a new ${browserName} tab: <strong style="color: #2271b1;"><span data-clipboard-text="${scheme}://flags/#translation-api" target="_blank" class="chrome-ai-translator-flags">${scheme}://flags/#translation-api ${ChromeAiTranslator.svgIcons('copy')}</span></strong>. Click on the URL to copy it, then open a new window and paste this URL to access the settings.</li>
                    <li>Ensure that the <strong>Experimental translation API</strong> option is set to <strong>Enabled</strong>.</li>
                    <li>Click on the <strong>Save</strong> button to apply the changes.</li>
                    <li>The Translator AI modal should now be enabled and ready for use.</li>
                </ol>
                <p>For more information, please refer to the <a href="https://developer.chrome.com/docs/ai/translator-api" target="_blank">documentation</a>.</p>   
                <p>If the issue persists, please ensure that your browser is up to date and restart your browser.</p>
                <p>If you continue to experience issues after following the above steps, please <a href="https://my.coolplugins.net/account/support-tickets/" target="_blank" rel="noopener">open a support ticket</a> with our team. We are here to help you resolve any problems and ensure a smooth translation experience.</p>
                <div style="text-align: right;">
                    <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                </div>
                </span>`);
            return message;
        }

        // Check if translation can be performed
        let status = await ChromeAiTranslator.languagePairAvality(sourceLanguage, targetLanguage);

        // Fall back to the static supported-languages list when the API reports
        // the pair as unsupported / unknown (same order as Polylang local-ai-translator).
        if (!["after-download", "downloadable", "available", "readily", "downloading"].includes(status)) {
            // Check if the target language is supported
            if (!supportedLanguages.includes(targetLanguage.toLowerCase()) && !supportedLanguages.includes(targetLanguage.split('-')[0])) {
                const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                    <strong>Language Support Information:</strong>
                    <ol>
                        <li>The current version of ${browserName} AI Translator does not support the Target Language <strong>${targetLanguageLabel} (${targetLanguage})</strong>.</li>
                        <li>To view the list of supported languages, please <span data-clipboard-text="${scheme}://on-device-translation-internals" target="_blank" class="chrome-ai-translator-flags"><strong style="color: #2271b1;">${scheme}://on-device-translation-internals ${ChromeAiTranslator.svgIcons('copy')}</strong></span>. Click on the URL to copy it, then open a new window and paste this URL to access the settings.</li>
                        <li>Ensure your ${browserName} browser is updated to the latest version for optimal performance.</li>
                    </ol>
                    <div style="text-align: right;">
                        <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                    </div>
                </span>`);
                return message;
            }

            // Check if the source language is supported
            if (!supportedLanguages.includes(sourceLanguage.toLowerCase()) && !supportedLanguages.includes(sourceLanguage.split('-')[0])) {
                const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                    <strong>Language Support Information:</strong>
                    <ol>
                        <li>The current version of ${browserName} AI Translator does not support the Source Language <strong>${sourceLanguageLabel} (${sourceLanguage})</strong></li>
                        <li>To view the list of supported languages, please <span data-clipboard-text="${scheme}://on-device-translation-internals" target="_blank" class="chrome-ai-translator-flags">${scheme}://on-device-translation-internals ${ChromeAiTranslator.svgIcons('copy')}</span>. Click on the URL to copy it, then open a new window and paste this URL to access the settings.</li>
                        <li>Ensure your ${browserName} browser is updated to the latest version for optimal performance.</li>
                    </ol>
                    <div style="text-align: right;">
                        <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                    </div>
                </span>`);
                return message;
            }
        }

        // Language pack can be downloaded — show an in-card loading state instead of View Error.
        // Download starts from a user gesture (opening the provider modal / clicking the loading control).
        if (status === "after-download" || status === "downloadable") {
            return jQuery('<span class="atlt-chromeai-download-pending"></span>')
                .attr('data-source', sourceLanguage)
                .attr('data-target', targetLanguage)
                .attr('data-source-label', sourceLanguageLabel || sourceLanguage)
                .attr('data-target-label', targetLanguageLabel || targetLanguage);
        }

        // Handle case where the language pack is unavailable (cannot be downloaded).
        if (status === "unavailable") {
            const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                <h4>Installation Instructions for Language Packs:</h4>
                <ol>
                    <li>
                        To proceed, please install the language pack for <strong>${targetLanguageLabel} (${targetLanguage})</strong> or <strong>${sourceLanguageLabel} (${sourceLanguage})</strong>.
                    </li>
                    <li>
                        After installing the language pack, add this language to your browser's system languages in ${browserName} settings.<br>
                        Go to <strong>Settings &gt; Languages &gt; Add languages</strong> and add <strong>${targetLanguageLabel}</strong> or <strong>${sourceLanguageLabel}</strong> to your preferred languages list & reload the page.
                    </li>
                    <li>
                        You can install it by visiting the following link: 
                        <strong style="color: #2271b1;">
                            <span data-clipboard-text="${scheme}://on-device-translation-internals" target="_blank" class="chrome-ai-translator-flags">
                                ${scheme}://on-device-translation-internals ${ChromeAiTranslator.svgIcons('copy')}
                            </span>
                        </strong>. Click on the URL to copy it, then open a new window and paste this URL to access the settings.
                    </li>
                    <li>
                        Please check if both your source <strong>(<span style="color:#2271b1">${sourceLanguage}</span>)</strong> and target <strong>(<span style="color:#2271b1">${targetLanguage}</span>)</strong> languages are available in the language packs list.
                    </li>
                    <li>
                        You need to install both language packs for translation to work. You can search for each language by its language code: <strong>${sourceLanguage}</strong> and <strong>${targetLanguage}</strong>.
                    </li>
                    <li>For more help, refer to the <a href="https://developer.chrome.com/docs/ai/translator-api#supported-languages" target="_blank">documentation to check supported languages</a>.</li>
                </ol>
                <div style="text-align: right;">
                    <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                </div>
            </span>`);
            return message;
        }

        // Handle case for language pack downloadable
        if (status === "downloading") {
            const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                <h4>Language Pack Download In Progress:</h4>
                <ol>
                    <li>
                        The language pack for <strong>${targetLanguageLabel} (${targetLanguage})</strong> or <strong>${sourceLanguageLabel} (${sourceLanguage})</strong> is already being downloaded.
                    </li>
                    <li>
                        <strong>You do not need to start the download again.</strong> Please wait for the download to complete. Once finished, the translation feature will become available automatically.
                    </li>
                    <li>
                        You can check the download progress by ${isEdge ? `opening the ${edgeLangRef}.` : `opening:
                        <strong style="color: #2271b1;">
                            <span data-clipboard-text="${scheme}://on-device-translation-internals" target="_blank" class="chrome-ai-translator-flags">
                                ${scheme}://on-device-translation-internals ${ChromeAiTranslator.svgIcons('copy')}
                            </span>
                        </strong>
                        . Click on the URL to copy it, then open a new window and paste this URL in ${browserName} to view the status.`}
                    </li>
                    <li>
                        <strong>What to do next:</strong>
                        <ul style="margin-top: .5em;">
                            <li>Wait for the download to finish. The status will change to <strong>Ready</strong> or <strong>Installed</strong> in the <strong>Language Packs</strong> section.</li>
                            <li>After the language pack is installed, you may need to <strong>reload</strong> or <strong>restart</strong> your browser for the changes to take effect.</li>
                        </ul>
                    </li>
                    <li>
                        For more help, refer to the <a href="https://developer.chrome.com/docs/ai/translator-api#supported-languages" target="_blank">documentation to check supported languages</a>.
                    </li>
                </ol>
                <div style="text-align: right;">
                    <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                </div>
            </span>`);
            return message;
        }

        // Handle case for language pack not readily available
        if (status !== 'readily' && status !== 'available') {
            const message = jQuery(`<span style="color: #ff4646; display: inline-block;">
                <h4>Language Pack Installation Required</h4>
                <ol>
                    <li>Please ensure that the language pack for <strong>${targetLanguageLabel} (${targetLanguage})</strong> or <strong>${sourceLanguageLabel} (${sourceLanguage})</strong> is installed and set as a preferred language in your browser.</li>
                    <li>${isEdge ? `To check the language, ${edgeLangRef}.` : `To install the language pack, visit <strong><span data-clipboard-text="${scheme}://on-device-translation-internals" target="_blank" class="chrome-ai-translator-flags">${scheme}://on-device-translation-internals ${ChromeAiTranslator.svgIcons('copy')}</span></strong>. Click on the URL to copy it, then open a new window and paste this URL to access the settings.`}</li>
                    <li>If you encounter any issues, please refer to the <a href="https://developer.chrome.com/docs/ai/translator-api#supported-languages" target="_blank">documentation to check supported languages</a> for further assistance.</li>
                </ol>
                <div style="text-align: right;">
                    <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
                </div>
            </span>`);
            return message;
        }

        return true;
    }

    static languagePairAvality=async (source, target)=>{

        if(('translation' in self && 'createTranslator' in self.translation)){
            const status = await self.translation.canTranslate({
                sourceLanguage: source,
                targetLanguage: target,
            });

            return status;
        }else if(('ai' in self && 'translator' in self.ai )){
            const translatorCapabilities = await self.ai.translator.capabilities();
            const status = await translatorCapabilities.languagePairAvailable(source, target);

            return status;
        }else if("Translator" in self && "create" in self.Translator){
            const status = await self.Translator.availability({
                sourceLanguage: source,
                targetLanguage: target,
            });

            return status;
        }

        return false;
    }

    /**
     * Proactively download the on-device language pack for a pair, then report the resulting availability.
     * Calling create() on a "downloadable" pair instructs Chrome/Edge to fetch the model automatically.
     *
     * @param {string} source - Source language code.
     * @param {string} target - Target language code.
     * @param {function} [onProgress] - Optional callback receiving downloadprogress events.
     * @returns {Promise<string|boolean>} Availability status after the download attempt.
     */
    static downloadLanguagePair = async (source, target, onProgress) => {
        try {
            if ('translation' in self && 'createTranslator' in self.translation) {
                await self.translation.createTranslator({ sourceLanguage: source, targetLanguage: target });
            } else if ('ai' in self && 'translator' in self.ai) {
                await self.ai.translator.create({ sourceLanguage: source, targetLanguage: target });
            } else if ('Translator' in self && 'create' in self.Translator) {
                await self.Translator.create({
                    sourceLanguage: source,
                    targetLanguage: target,
                    monitor(m) {
                        m.addEventListener('downloadprogress', (e) => {
                            if (typeof onProgress === 'function') {
                                onProgress(e);
                            }
                            console.log(`Downloaded ${e.loaded * 100}%`);
                        });
                    },
                });
            }
        } catch (err) {
            console.log('Language pack download error:', err);
        }

        // Re-check availability after the download attempt.
        if ('translation' in self && 'createTranslator' in self.translation) {
            return await self.translation.canTranslate({ sourceLanguage: source, targetLanguage: target });
        } else if ('ai' in self && 'translator' in self.ai) {
            const capabilities = await self.ai.translator.capabilities();
            return await capabilities.languagePairAvailable(source, target);
        } else if ('Translator' in self && 'create' in self.Translator) {
            return await self.Translator.availability({ sourceLanguage: source, targetLanguage: target });
        }

        return false;
    }

    /**
     * Starts the on-device language-pack download and reports progress via callback.
     * Must be invoked from within a user gesture (transient activation).
     *
     * @param {string} source
     * @param {string} target
     * @param {function} [onProgress]
     * @returns {Promise<{ok: boolean, status: string|boolean}>}
     */
    static startLanguagePackDownload = async (source, target, onProgress) => {
        const finalStatus = await ChromeAiTranslator.downloadLanguagePair(source, target, onProgress);
        const ok = finalStatus === 'available' || finalStatus === 'readily' || finalStatus === true;
        return { ok, status: finalStatus };
    }

    /**
     * Builds the fallback "download failed" notice used by View Error after an unsuccessful pack download.
     */
    static languagePackDownloadFailedNotice = (source, target, sourceLabel, targetLabel) => {
        const scheme = ChromeAiTranslator.browserScheme();
        const browserName = ChromeAiTranslator.browserName();
        const isEdge = ChromeAiTranslator.isEdge();
        const edgeLangRef = `<a href="https://microsoftedge.github.io/Demos/built-in-ai/playgrounds/translator-api/" target="_blank" rel="noopener"><strong style="color: #2271b1;">test your language on the Edge Translator API playground</strong></a>`;

        return jQuery(`<span style="color: #ff4646; display: inline-block;">
            <h4>Language Pack Download Failed:</h4>
            <ol>
                <li>The language pack for <strong>${targetLabel} (${target})</strong> or <strong>${sourceLabel} (${source})</strong> could not be downloaded automatically.</li>
                <li>${isEdge ? `You can ${edgeLangRef}.` : `Check status at <span data-clipboard-text="${scheme}://on-device-translation-internals" target="_blank" class="chrome-ai-translator-flags"><strong style="color: #2271b1;">${scheme}://on-device-translation-internals ${ChromeAiTranslator.svgIcons('copy')}</strong></span>. Click the URL to copy it, then paste it in a new ${browserName} tab.`}</li>
                <li>After the language pack is installed, click <strong>Reload Page</strong> below and try again.</li>
            </ol>
            <div style="text-align: right;">
                <button onclick="location.reload()" class="atlt-error-reload-btn">Reload Page</button>
            </div>
        </span>`);
    }

    AITranslator=async (targetLanguage)=>{
        if(('translation' in self && 'createTranslator' in self.translation)){
            const translator=await self.translation.createTranslator({
                sourceLanguage: this.sourceLanguage,
                targetLanguage,
            });

            return translator;
        }else if(('ai' in self && 'translator' in self.ai )){
            const translator = await self.ai.translator.create({
                sourceLanguage: this.sourceLanguage,
                targetLanguage,
              });

            return translator;
        }else if("Translator" in self && "create" in self.Translator){
            const translator = await self.Translator.create({
                sourceLanguage: this.sourceLanguage,
                targetLanguage,
            });

            return translator;
        }

        return false;
    }

    // Method to initialize the translation process
    init = async () => {
        this.appendBtn();
        this.translationStart = false; // Flag to indicate if translation has started
        this.completedTranslateIndex = -1; // No strings have completed yet.
        this.completedCharacterCount = 0; // Count of characters translated
        this.translateBtnEvents(); // Set up button events
        if (this.progressBarSelector) {
            jQuery(this.progressBarSelector).find('.chrome-ai-translator_progress_bar, .chrome-ai-translator-strings-count').remove();
        }
    };

    /**
     * Appends a translation button to the specified button selector.
     * The button is styled with primary button classes and includes
     * any additional classes specified in `this.btnClass`.
     */
    appendBtn = () => {
        this.translateBtn = jQuery(`<button class="button button-primary${this.btnClass ? ' ' + this.btnClass : ''}">${this.btnText}</button>`);
        jQuery(this.btnSelector).append(this.translateBtn);
    }

    // Method to set up button events for translation
    translateBtnEvents = (e) => {
        if (!this.btnSelector || jQuery(this.btnSelector).length === 0) return this.onLanguageError("The button selector is missing. Please provide a valid selector for the button.");
        if (!this.stringSelector || jQuery(this.stringSelector).length === 0) return this.onLanguageError("The string selector is missing. Please provide a valid selector for the strings to be translated.");

        this.translateStatus = true; // Set translation status to true
        this.translateBtn.off("click"); // Clear previous click handlers
        this.translateBtn.prop("disabled", false); // Enable the button

        // Set up click event for starting translation
        if (!this.translationStart) {
            this.translateBtn.on("click", this.startTranslationProcess);
        } else if (this.translateStringEle.length > (this.completedTranslateIndex + 1)) {
            this.translateBtn.on("click", () => {
                this.onStartTranslationProcess(); // Call the start translation callback
                this.stringTranslation(this.completedTranslateIndex + 1).catch(this.translationError);
            });
        } else {
            this.onComplete({ translatedStringsCount: this.completedCharacterCount }); // Call the complete callback
            this.translateBtn.prop("disabled", true); // Disable the button
        }
    };

    // Method to start the translation process
    startTranslationProcess = async () => {
        this.onStartTranslationProcess(); // Call the start translation callback
        const langCode = this.defaultLang; // Get the default language code

        this.translationStart = true; // Set translation start flag
        this.translateStringEle = jQuery(this.stringSelector); // Get the elements to translate

        // Calculate total character count for progress tracking
        this.totalStringCount = Array.from(this.translateStringEle).map(ele => ele.innerText.length).reduce((a, b) => a + b, 0);

        // Create a translator instance
        try {
            this.translator = await this.AITranslator(langCode);
            if (this.translateStatus && this.translateStringEle.length > 0) {
                await this.stringTranslation(this.completedTranslateIndex + 1);
            }
        } catch (error) {
            this.translationError(error);
        }
    };

    translationError = (error) => {
        this.stopTranslation();
        this.onLanguageError(jQuery('<span></span>').text('Browser AI translation failed. Please retry or check your browser setup.'));
    };

    // Method to translate a specific string at the given index
    stringTranslation = async (index) => {
        if (!this.translateStatus) return; // Exit if translation is stopped
        const ele = this.translateStringEle[index]; // Get the element to translate
        this.onBeforeTranslate(ele); // Call the before translation callback
        const orignalText = ele.innerText;
        let originalString = [];

        if (ele.childNodes.length > 0 && !ele.querySelector('.notranslate')) {
            ele.childNodes.forEach(child => {
                if (child.nodeType === 3 && child.nodeValue.trim() !== '') {
                    originalString.push(child);
                }
            });
        } else if (ele.querySelector('.notranslate')) {
            ele.childNodes.forEach(child => {
                if (child.nodeType === 3 && child.nodeValue.trim() !== '') {
                    originalString.push(child);
                }
            });
        }

        if (originalString.length > 0) {
            await this.stringTranslationBatch(originalString, 0);
        }

        if (!this.translateStatus) return;
        this.completedCharacterCount += orignalText.length; // Update character count
        this.completedTranslateIndex = index; // Update completed index
        if (this.progressBarSelector) {
            this.updateProgressBar(); // Update the progress bar
        }
        this.onAfterTranslate(ele); // Call the after translation callback

        // Continue translating the next string if available
        if (this.translateStringEle.length > index + 1) {
            await this.stringTranslation(this.completedTranslateIndex + 1);
        }

        // If all strings are translated, complete the process
        if (index === this.translateStringEle.length - 1) {
            this.translateBtn.prop("disabled", true); // Disable the button
            this.onComplete({ characterCount: this.completedCharacterCount }); // Call the complete callback
        }
    };

    stringTranslationBatch = async (originalString, index) => {
        const translatedString = await this.translator.translate(originalString[index].nodeValue); // Translate the string

        if (!this.translateStatus) return;
        if (translatedString && '' !== translatedString) {
            originalString[index].nodeValue = translatedString; // Set the translated string
        }

        if (index < originalString.length - 1) {
            await this.stringTranslationBatch(originalString, index + 1);
        }

        return true;
    }

    // Method to update the shared modal progress bar
    updateProgressBar = () => {
        const progressValue = Math.min(100, Math.round((this.completedCharacterCount / Math.max(1, this.totalStringCount)) * 100));
        const $modal = jQuery(this.progressBarSelector).closest('.ChromeAiTranslator-widget-container');
        $modal.find('#myProgressBar').css('width', `${progressValue}%`);
        $modal.find('#progressText').text(`${progressValue}%`);
    };

    // Method to stop the translation process
    stopTranslation = () => {
        this.translateStatus = false; // Set translation status to false
        this.onStopTranslation();
    }

    // Method to reinitialize button events
    reInit = () => {
        this.translateBtnEvents(); // Re-setup button events
    }

    // Method to start translation from the current index
    startTranslation = () => {
        this.translateStatus = true; // Set translation status to true
        this.startTranslationProcess(this.completedTranslateIndex + 1); // Start translation process
    }

    
    static svgIcons=(iconName)=>{
        const Icons={
            'copy':`<svg stroke="currentColor" fill="currentColor" stroke-width="0" viewBox="0 0 448 512" height="16px" width="16px" xmlns="http://www.w3.org/2000/svg" fill="#2271b1"><path d="M433.941 65.941l-51.882-51.882A48 48 0 0 0 348.118 0H176c-26.51 0-48 21.49-48 48v48H48c-26.51 0-48 21.49-48 48v320c0 26.51 21.49 48 48 48h224c26.51 0 48-21.49 48-48v-48h80c26.51 0 48-21.49 48-48V99.882a48 48 0 0 0-14.059-33.941zM266 464H54a6 6 0 0 1-6-6V150a6 6 0 0 1 6-6h74v224c0 26.51 21.49 48 48 48h96v42a6 6 0 0 1-6 6zm128-96H182a6 6 0 0 1-6-6V54a6 6 0 0 1 6-6h106v88c0 13.255 10.745 24 24 24h88v202a6 6 0 0 1-6 6zm6-256h-64V48h9.632c1.591 0 3.117.632 4.243 1.757l48.368 48.368a6 6 0 0 1 1.757 4.243V112z"></path></svg>`
        }

        return Icons[iconName] || '';
    }
}

// Call ChromeAiTranslator Object and start translation
((jQuery) => {
    let startTime = null;
    let TranslatorObject = {};
    let transalationInitialize = false;

    const translatorOptions = () => ({
        mainWrapperSelector: "#ChromeAiTranslator-widget-model",
        btnSelector: "#ChromeAiTranslator-widget-model #chrome_ai_translator_element",
        stringSelector: "#ChromeAiTranslator-widget-model .atlt_string_container table tbody tr td.target.translate",
        progressBarSelector: "#ChromeAiTranslator-widget-model .atlt_translate_progress",
        sourceLanguage: "en",
        targetLanguage: window.locoConf.conf.locale.lang,
        targetLanguageLabel: window.locoConf.conf.locale.label,
        onStartTranslationProcess: startTransaltion,
        onComplete: completeTranslation,
        onLanguageError: languageError,
        onBeforeTranslate: beforeTranslate,
        onStopTranslation: onStopTranslation
    });

    async function bootTranslator() {
        try {
            TranslatorObject = await ChromeAiTranslator.Object(translatorOptions());
        } catch (error) {
            TranslatorObject = {};
            languageError(jQuery('<span></span>').text('Browser AI availability could not be checked. Please reload or check your browser setup.'));
        }
        transalationInitialize = false;
        return TranslatorObject && typeof TranslatorObject.init === 'function';
    }

    async function prepareChromeAiTranslator() {
        const stringsToTranslate = jQuery("#ChromeAiTranslator-widget-model .atlt_string_container table tbody tr td.target.translate");
        if (!stringsToTranslate.length) {
            return false;
        }
        if (!TranslatorObject || typeof TranslatorObject.init !== 'function') {
            return false;
        }
        if (!transalationInitialize) {
            transalationInitialize = true;
            await TranslatorObject.init();
        } else if (typeof TranslatorObject.reInit === 'function') {
            await TranslatorObject.reInit();
        }
        return true;
    }

    async function autoStartChromeAiTranslation() {
        const ready = await prepareChromeAiTranslator();
        if (!ready) {
            return;
        }

        let attempts = 0;
        while (attempts < 30) {
            const $btn = jQuery("#ChromeAiTranslator-widget-model #chrome_ai_translator_element button").first();
            if ($btn.length) {
                $btn.trigger('click');
                return;
            }
            attempts += 1;
            await new Promise((resolve) => setTimeout(resolve, 100));
        }
    }

    jQuery(document).ready(async () => {
        const conf = window.locoConf && window.locoConf.conf;
        if (!conf || !conf.locale || typeof conf.locale.lang !== 'string' || !conf.locale.lang.trim()
            || !jQuery('#ChromeAiTranslator-widget-model').length) return;
        await bootTranslator();

        jQuery(document).on("click", "#ChromeAiTranslator_settings_btn, #EdgeAiTranslator_settings_btn", function () {
            prepareChromeAiTranslator();
        });

        jQuery(document).off('atlt:chrome-ai-start.atltChromeAi').on('atlt:chrome-ai-start.atltChromeAi', function () {
            autoStartChromeAiTranslation();
        });

        // Re-check language support after an on-device pack finishes downloading (no page reload).
        jQuery(document).off('atlt:chrome-ai-reinit.atltChromeAi').on('atlt:chrome-ai-reinit.atltChromeAi', async function () {
            const ok = await bootTranslator();
            if (ok) {
                jQuery("#ChromeAiTranslator_settings_btn, #EdgeAiTranslator_settings_btn").show();
                jQuery("#atlt-chromeai-disabled-message, #atlt-edgeai-disabled-message").hide();
                jQuery(document).trigger('atlt:chrome-ai-ready');
            }
        });

        jQuery(document).on('atlt:chrome-ai-cancel.atltChromeAi', () => {
            if (typeof TranslatorObject.stopTranslation === 'function') TranslatorObject.stopTranslation();
        });

        jQuery(window).on("click", (event) => {
            if (!TranslatorObject || typeof TranslatorObject.stopTranslation !== 'function') {
                return;
            }
            if (!event.target.closest(".modal-content") && !event.target.closest("#atlt-dialog")) {
                TranslatorObject.stopTranslation();
            }
        });

        jQuery(document).on("click", ".ChromeAiTranslator-widget-header .close", () => {
            if (TranslatorObject && typeof TranslatorObject.stopTranslation === 'function') {
                TranslatorObject.stopTranslation();
            }
        });
    });

    const startTransaltion = () => {
        startTime = Date.now();
        const stringContainer = jQuery("#ChromeAiTranslator-widget-model .modal-content .atlt_string_container");
        if (stringContainer[0].scrollHeight > 100) {
            jQuery("#ChromeAiTranslator-widget-model .atlt_translate_progress").fadeIn("slow");
        }
    }

    const onStopTranslation = () => {
        jQuery("#ChromeAiTranslator-widget-model .atlt_translate_progress").fadeOut("slow");
    }
    
    const beforeTranslate = (ele) => {
        const stringContainer = jQuery("#ChromeAiTranslator-widget-model .modal-content .atlt_string_container");
    
        const scrollStringContainer = (position) => {
            stringContainer.scrollTop(position);
        };
    
        const stringContainerPosition = stringContainer[0].getBoundingClientRect();
    
        const eleTopPosition = ele.closest("tr").offsetTop;
        const containerHeight = stringContainer.height();
    
        if (eleTopPosition > (containerHeight + stringContainerPosition.y)) {
            scrollStringContainer(eleTopPosition - containerHeight + ele.offsetHeight);
        }
    }
    
    const completeTranslation = (data) => {
        const totalTime = Math.round((Date.now() - startTime) / 1000); // Calculate time in seconds    
        
        jQuery("#ChromeAiTranslator-widget-model .atlt_stats").fadeIn("slow");
        const container = jQuery("#ChromeAiTranslator-widget-model");
        container.data('translation-time', totalTime);
        container.data('translation-provider', ChromeAiTranslator.isEdge() ? 'edge-ai' : 'chrome-ai');
        setTimeout(() => {
            jQuery("#ChromeAiTranslator-widget-model .atlt_save_strings").prop("disabled", false);
            jQuery("#ChromeAiTranslator-widget-model .atlt_translate_progress").fadeOut("slow");
        }, 2500);
    }

    const handleDisabledMessage = msg => {
        jQuery('#atlt-chromeai-disabled-message, #atlt-edgeai-disabled-message').off('click.chromeAiError').on('click.chromeAiError', function (e) {
            e.preventDefault();
            e.stopPropagation();

            const $overlay = jQuery("#atlt-provider-overlay");
            if ($overlay.is(":visible")) {
                $overlay.fadeOut(120);
                jQuery("body").removeClass("atlt-provider-modal-open");
            }

            if (jQuery.fn.dialog) {
                const $legacyDialog = jQuery("#atlt-dialog");
                if ($legacyDialog.dialog && $legacyDialog.dialog("instance")) {
                    $legacyDialog.dialog('close');
                }
            }

            // Ensure the shared status content node exists even when only the Edge card is shown.
            let $statusContent = jQuery("#atlt-chromeai-disabled-message-content");
            if (!$statusContent.length) {
                $statusContent = jQuery('<div id="atlt-chromeai-disabled-message-content" style="display:none;"></div>').appendTo('body');
            }

            // Unsupported-browser notice is provider-specific (Chrome vs Edge Built-in AI cards).
            const forEdge = jQuery(this).is('#atlt-edgeai-disabled-message') || ChromeAiTranslator.isEdge();
            let $notice = jQuery(msg);
            if ($notice.is('[data-atlt-unsupported-browser]') || $notice.find('[data-atlt-unsupported-browser]').addBack('[data-atlt-unsupported-browser]').length) {
                $notice = ChromeAiTranslator.unsupportedBrowserNotice(forEdge);
            }

            const statusDialog = $statusContent.empty().append($notice);

            initializeClipboard();

            if (!jQuery.fn.dialog) {
                return;
            }

            statusDialog.dialog(statusDialog.dialog("instance") ? "open" : {
                title: (forEdge ? 'Edge' : 'Chrome') + ' AI Translator Status',
                modal: true,
                width: 500,
                draggable: false,
                closeOnEscape: true,
                buttons: { Cancel: function() { jQuery(this).dialog('close'); } },
                open: function() {
                    jQuery(this).find('a:focus, .chrome-ai-translator-flags:focus').blur();
                },
                close: function() { jQuery(this).dialog('destroy'); }
            });
        });
    };

    function initializeClipboard() {
        const clipboardElements = document.querySelectorAll('.chrome-ai-translator-flags');
        
        const copyClipboard = async (text, startCopyStatus, endCopyStatus) => {
            if (!text || text === "") return;
            
            try {
                if (navigator && navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(text);
                } else {
                    const div = document.createElement('div');
                    div.textContent = text;
                    document.body.appendChild(div);

                    if (window.getSelection && document.createRange) {
                        const range = document.createRange();
                        range.selectNodeContents(div);

                        const selection = window.getSelection();
                        selection.removeAllRanges(); // clear any existing selection
                        selection.addRange(range);   // select the range
                    }

                    if (document.execCommand) {
                        document.execCommand('copy');
                    }
                    document.body.removeChild(div); // Clean up the temporary div
                }
                
                startCopyStatus();
                setTimeout(endCopyStatus, 800);
            } catch (err) {
                console.error('Error copying text to clipboard:', err);
            }
        };
    
        clipboardElements.forEach(element => {
            element.classList.add('atlt-tooltip-element');
            
            element.addEventListener('click', (e) => {
                e.preventDefault();
                
                const toolTipExists = element.querySelector('.atlt-tooltip');
                if (toolTipExists) {
                    return;
                }
                
                const toolTipElement = document.createElement('span');
                toolTipElement.textContent = "Text to be copied.";
                toolTipElement.className = 'atlt-tooltip';
                element.appendChild(toolTipElement);
                
                copyClipboard(
                    element.getAttribute('data-clipboard-text'),
                    () => {
                        toolTipElement.classList.add('atlt-tooltip-active');
                    },
                    () => {
                        setTimeout(() => {
                            toolTipElement.remove();
                        }, 800);
                    }
                );
            });
        });
      }

    const languageError = msg => {

        const $msg = jQuery(msg);
        // Language pack missing: show in-card loading UI and start download from a user gesture (no popup/reload).
        if ($msg.hasClass('atlt-chromeai-download-pending')) {
            const pending = {
                source: $msg.attr('data-source'),
                target: $msg.attr('data-target'),
                sourceLabel: $msg.attr('data-source-label'),
                targetLabel: $msg.attr('data-target-label'),
            };
            window.AtltChromeLangDownloadPending = pending;
            jQuery(document).trigger('atlt:chrome-lang-download', pending);
            return;
        }

        jQuery("#ChromeAiTranslator_settings_btn, #EdgeAiTranslator_settings_btn").hide();
        jQuery("#atlt-chromeai-disabled-message, #atlt-edgeai-disabled-message").show();
        handleDisabledMessage(msg);
        jQuery(document).trigger('atlt:chrome-config-error');
    };

    // Used after an in-card language-pack download fails — swap Loading → View Error + popup notice.
    jQuery(document).off('atlt:chrome-show-error.atltChromeAi').on('atlt:chrome-show-error.atltChromeAi', function (_e, msg) {
        jQuery("#ChromeAiTranslator_settings_btn, #EdgeAiTranslator_settings_btn").hide();
        jQuery("#atlt-chromeai-disabled-message, #atlt-edgeai-disabled-message").show();
        handleDisabledMessage(msg);
        jQuery(document).trigger('atlt:chrome-config-error');
    });

})(jQuery);
