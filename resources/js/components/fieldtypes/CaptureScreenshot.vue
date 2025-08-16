<template>
    <div class="screenshot-capture-fieldtype">
        <!-- Display current screenshot URL if it exists -->
        <div v-if="value" class="mb-3">
            <label class="text-xs font-semibold text-gray-600 uppercase tracking-wide">Current Screenshot</label>
            <div class="mt-1">
                <a :href="value" target="_blank" class="text-blue-600 hover:text-blue-800 text-sm">
                    {{ value }}
                </a>
            </div>
        </div>

        <!-- Screenshot capture button -->
        <button
            type="button"
            class="btn"
            :class="buttonClass"
            :disabled="isCapturing"
            @click="captureScreenshot"
        >
            <svg v-if="!isCapturing" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0118.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
            </svg>
            <svg v-else class="animate-spin w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ buttonText }}
        </button>

        <!-- Status messages -->
        <div v-if="message" class="mt-2">
            <div :class="messageClass" class="text-sm p-2 rounded">
                {{ message }}
            </div>
        </div>
    </div>
</template>

<script>
export default {
    mixins: [Fieldtype],

    data() {
        return {
            isCapturing: false,
            message: null,
            messageType: null,
        };
    },

    computed: {
        buttonText() {
            return this.isCapturing ? 'Capturing Screenshot...' : 'Capture Screenshot';
        },

        buttonClass() {
            if (this.isCapturing) {
                return 'bg-gray-400 cursor-not-allowed';
            }
            return 'bg-blue-600 hover:bg-blue-700 text-black';
        },

        messageClass() {
            if (this.messageType === 'success') {
                return 'bg-green-100 text-green-800 border border-green-200';
            } else if (this.messageType === 'error') {
                return 'bg-red-100 text-red-800 border border-red-200';
            }
            return '';
        },

        entryId() {
            // Try to get entry ID from various sources
            if (this.meta && this.meta.entry_id) {
                return this.meta.entry_id;
            }
            
            // Extract from URL if available
            const url = window.location.href;
            const matches = url.match(/\/entries\/([^\/\?]+)/);
            return matches ? matches[1] : null;
        },

     websiteUrl() {
    // Debug: traverse the component tree to find the data
    let component = this;
    while (component) {
        console.log(`Checking component (uid: ${component._uid}):`, component);
        console.log(`  values:`, component.values);
        console.log(`  _data:`, component._data);
        console.log(`  $data:`, component.$data);
        
        // Check if this component has the values we need
        if (component.values && component.values.website_url) {
            console.log('Found website_url in component:', component.values.website_url);
            const linkValue = component.values.website_url;
            
            if (typeof linkValue === 'object' && linkValue.url) {
                return linkValue.url;
            }
            if (typeof linkValue === 'string') {
                return linkValue;
            }
        }
        
        // Check _data as well
        if (component._data && component._data.values && component._data.values.website_url) {
            console.log('Found website_url in _data:', component._data.values.website_url);
            const linkValue = component._data.values.website_url;
            
            if (typeof linkValue === 'object' && linkValue.url) {
                return linkValue.url;
            }
            if (typeof linkValue === 'string') {
                return linkValue;
            }
        }
        
        // Move up to parent
        component = component.$parent;
    }
    
    console.log('No website_url found in any parent component');
    return null;
}
    },

   methods: {
    async captureScreenshot() {
    if (!this.entryId) {
        this.showMessage('Could not determine entry ID', 'error');
        return;
    }

    if (!this.websiteUrl) {
        this.showMessage('No website URL found for this entry', 'error');
        return;
    }

    this.isCapturing = true;
    this.message = null;

    try {
        // Get CSRF token from fieldtype's preloaded meta
        let csrfToken = null;
        if (this.meta && this.meta.csrf_token) {
            csrfToken = this.meta.csrf_token;
        }

        console.log('CSRF token from meta:', csrfToken);
        console.log('Available meta:', this.meta);

        const headers = {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        };

        // Add CSRF token if available
        if (csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const response = await fetch('/admin/capture-screenshot', {
            method: 'POST',
            headers: headers,
            body: JSON.stringify({
                entry_id: this.entryId,
                website_url: this.websiteUrl
            })
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }

        const data = await response.json();

        if (data.success) {
            this.showMessage('Screenshot captured successfully!', 'success');
            this.update(data.screenshot_url);
            
            setTimeout(() => {
                window.location.reload();
            }, 1500);
        } else {
            this.showMessage(data.message || 'Failed to capture screenshot', 'error');
        }
    } catch (error) {
        console.error('Screenshot capture error:', error);
        this.showMessage('Error capturing screenshot: ' + error.message, 'error');
    } finally {
        this.isCapturing = false;
    }
},
    showMessage(text, type) {
        this.message = text;
        this.messageType = type;
        
        // Auto-hide success messages after 3 seconds
        if (type === 'success') {
            setTimeout(() => {
                this.message = null;
                this.messageType = null;
            }, 3000);
        }
    }
}
};
</script>