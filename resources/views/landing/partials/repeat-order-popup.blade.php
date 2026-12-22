<div id="repeatOrderPopup" role="dialog" aria-modal="true"
     style="display:none; position:fixed; inset:0; z-index:99999; box-sizing:border-box; background:rgba(0,0,0,.6); align-items:center; justify-content:center; padding:16px;">
    <div style="box-sizing:border-box; width:100%; max-width:440px; max-height:90vh; overflow-y:auto; background:#ffffff; border-radius:16px; padding:clamp(20px, 6vw, 32px); text-align:center; box-shadow:0 20px 50px rgba(0,0,0,.25);">
        <p data-message style="margin:0 0 24px; font-size:clamp(18px, 5vw, 21px); font-weight:700; line-height:1.7; color:#111827;"></p>

        <a data-call style="display:none; box-sizing:border-box; flex-direction:column; align-items:center; justify-content:center; min-height:68px; margin-bottom:12px; padding:10px 12px; border-radius:12px; background:#111827; color:#ffffff; line-height:1.35; text-decoration:none;">
            <span style="font-size:clamp(16px, 4.5vw, 18px); font-weight:700;">📞 কল করুন</span>
            <span data-number style="font-size:clamp(20px, 6vw, 24px); font-weight:800; white-space:nowrap;"></span>
        </a>

        <a data-whatsapp target="_blank" rel="noopener" style="display:none; box-sizing:border-box; flex-direction:column; align-items:center; justify-content:center; min-height:68px; margin-bottom:12px; padding:10px 12px; border-radius:12px; background:#15803d; color:#ffffff; line-height:1.35; text-decoration:none;">
            <span style="font-size:clamp(16px, 4.5vw, 18px); font-weight:700;">💬 মেসেজ করুন</span>
            <span data-number style="font-size:clamp(20px, 6vw, 24px); font-weight:800; white-space:nowrap;"></span>
        </a>

        <button type="button" data-close style="width:100%; min-height:48px; border:1px solid #d1d5db; border-radius:12px; background:#ffffff; font-family:inherit; font-size:17px; font-weight:700; color:#374151; cursor:pointer;">
            বন্ধ করুন
        </button>
    </div>
</div>

<script>
(function () {
    const popup = document.getElementById('repeatOrderPopup');
    const originalFetch = window.fetch.bind(window);

    function setLink(selector, url, number) {
        const link = popup.querySelector(selector);
        link.style.display = url ? 'flex' : 'none';
        if (url) {
            link.href = url;
            link.querySelector('[data-number]').textContent = number;
        }
    }

    function show(data) {
        popup.querySelector('[data-message]').textContent = data.message;
        setLink('[data-call]', data.call_url, data.call_number);
        setLink('[data-whatsapp]', data.whatsapp_url, data.whatsapp_number);
        popup.style.display = 'flex';
    }

    popup.querySelector('[data-close]').addEventListener('click', () => popup.style.display = 'none');

    window.fetch = async function (...args) {
        const response = await originalFetch(...args);

        if (response.status === 423) {
            response.clone().json()
                .then(data => data.repeat_order && show(data.repeat_order))
                .catch(error => console.error('Repeat order popup failed:', error));
        }

        return response;
    };
})();
</script>
