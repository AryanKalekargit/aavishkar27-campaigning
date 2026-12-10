/**
 * Aavishkar'27 Official Receipt Image & WhatsApp Share Engine
 * Uses html-to-image to render strict 1080 x 1350 px (4:5 aspect ratio) PNG receipts
 * and share them directly to participants via WhatsApp.
 */
(function (window, document) {
  'use strict';

  var EXPORT_WIDTH = 1080;
  var EXPORT_HEIGHT = 1350;
  var SHEET_WIDTH = 720;
  var SHEET_HEIGHT = 900;
  var PIXEL_RATIO = EXPORT_WIDTH / SHEET_WIDTH; // 1.5 -> 720 * 1.5 = 1080, 900 * 1.5 = 1350

  function showToast(message, durationMs) {
    var toast = document.getElementById('rcShareToast');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'rcShareToast';
      toast.className = 'no-print';
      toast.style.cssText = [
        'position:fixed',
        'bottom:1.5rem',
        'left:50%',
        'transform:translateX(-50%)',
        'background-color:#16A34A',
        'color:#FFFFFF',
        'padding:0.8rem 1.4rem',
        'border-radius:8px',
        'font-family:Poppins,sans-serif',
        'font-size:0.82rem',
        'font-weight:600',
        'box-shadow:0 8px 28px rgba(0,0,0,0.45)',
        'z-index:99999',
        'text-align:center',
        'max-width:92vw',
        'line-height:1.4'
      ].join(';');
      document.body.appendChild(toast);
    }
    toast.innerHTML = message;
    toast.style.display = 'block';
    clearTimeout(toast._hideTimer);
    toast._hideTimer = setTimeout(function () {
      toast.style.display = 'none';
    }, durationMs || 7000);
  }

  async function waitForAssets(doc, container) {
    if (doc.fonts && doc.fonts.ready) {
      try {
        await Promise.race([
          doc.fonts.ready,
          new Promise(function (resolve) { setTimeout(resolve, 1500); })
        ]);
      } catch (e) { /* ignore font check errors */ }
    }

    var imgs = Array.prototype.slice.call(container.querySelectorAll('img'));
    await Promise.all(imgs.map(function (img) {
      if (img.complete && img.naturalWidth > 0) return Promise.resolve();
      return new Promise(function (resolve) {
        var timer = setTimeout(resolve, 2500);
        img.addEventListener('load', function () { clearTimeout(timer); resolve(); }, { once: true });
        img.addEventListener('error', function () { clearTimeout(timer); resolve(); }, { once: true });
      });
    }));
  }

  function normalizeExactCanvas(rawCanvas) {
    if (rawCanvas.width === EXPORT_WIDTH && rawCanvas.height === EXPORT_HEIGHT) {
      return rawCanvas;
    }
    var exactCanvas = document.createElement('canvas');
    exactCanvas.width = EXPORT_WIDTH;
    exactCanvas.height = EXPORT_HEIGHT;
    var ctx = exactCanvas.getContext('2d');
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, EXPORT_WIDTH, EXPORT_HEIGHT);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(rawCanvas, 0, 0, EXPORT_WIDTH, EXPORT_HEIGHT);
    return exactCanvas;
  }

  async function captureElementToCanvas(sheetElement, targetWindow) {
    var win = targetWindow || window;
    var doc = sheetElement.ownerDocument || document;
    var hti = win.htmlToImage || window.htmlToImage;

    if (!hti || typeof hti.toCanvas !== 'function') {
      throw new Error('html-to-image library is not loaded.');
    }

    await waitForAssets(doc, sheetElement);

    var baseOptions = {
      width: SHEET_WIDTH,
      height: SHEET_HEIGHT,
      canvasWidth: SHEET_WIDTH,
      canvasHeight: SHEET_HEIGHT,
      pixelRatio: PIXEL_RATIO,
      backgroundColor: '#FFFFFF',
      cacheBust: false,
      style: {
        transform: 'none',
        transformOrigin: 'top left',
        margin: '0',
        marginBottom: '0',
        boxShadow: 'none',
        borderRadius: '0',
        position: 'relative',
        left: '0',
        top: '0'
      }
    };

    var rawCanvas;
    try {
      rawCanvas = await hti.toCanvas(sheetElement, baseOptions);
    } catch (err) {
      // Fallback with skipFonts if an external stylesheet blocks CSS rule reading offline
      console.warn('html-to-image retrying with skipFonts:', err);
      var fallbackOptions = Object.assign({}, baseOptions, { skipFonts: true });
      rawCanvas = await hti.toCanvas(sheetElement, fallbackOptions);
    }

    return normalizeExactCanvas(rawCanvas);
  }

  function canvasToPngBlob(canvas) {
    return new Promise(function (resolve, reject) {
      canvas.toBlob(function (blob) {
        if (blob) resolve(blob);
        else reject(new Error('Failed to encode PNG blob.'));
      }, 'image/png');
    });
  }

  function triggerDownload(blobOrDataUrl, filename) {
    var link = document.createElement('a');
    if (typeof blobOrDataUrl === 'string') {
      link.href = blobOrDataUrl;
    } else {
      link.href = URL.createObjectURL(blobOrDataUrl);
    }
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  }

  function showMobileShareModal(file, waText, waUrl) {
    var existing = document.getElementById('rcMobileShareModal');
    if (existing) existing.remove();

    var objectUrl = URL.createObjectURL(file);
    var modal = document.createElement('div');
    modal.id = 'rcMobileShareModal';
    modal.className = 'no-print';
    modal.style.cssText = 'position:fixed;inset:0;background:rgba(8,9,12,0.85);z-index:100000;display:flex;align-items:center;justify-content:center;padding:1rem;backdrop-filter:blur(4px);';

    modal.innerHTML =
      '<div style="background:#171A23;border:1px solid #C6A45B;border-radius:12px;max-width:380px;width:100%;padding:1.25rem;color:#FFFFFF;font-family:Poppins,sans-serif;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,0.6);">' +
        '<div style="font-size:0.7rem;font-weight:700;letter-spacing:0.12em;color:#C6A45B;text-transform:uppercase;margin-bottom:0.25rem;">1080 × 1350 PNG READY</div>' +
        '<div style="font-size:1rem;font-weight:700;margin-bottom:0.75rem;">Share Receipt on WhatsApp</div>' +
        '<img src="' + objectUrl + '" alt="Receipt Preview" style="width:160px;height:200px;object-fit:contain;border-radius:6px;border:1px solid #343943;margin:0 auto 0.9rem auto;display:block;background:#FFF;">' +
        '<div style="display:flex;flex-direction:column;gap:0.55rem;">' +
          '<button type="button" id="rcModalNativeShareBtn" style="width:100%;padding:0.75rem;background:#16A34A;color:#FFFFFF;border:none;border-radius:6px;font-weight:700;font-size:0.82rem;cursor:pointer;text-transform:uppercase;letter-spacing:0.05em;">Share Image to WhatsApp</button>' +
          '<button type="button" id="rcModalDownloadBtn" style="width:100%;padding:0.65rem;background:#C6A45B;color:#08090C;border:none;border-radius:6px;font-weight:700;font-size:0.78rem;cursor:pointer;text-transform:uppercase;letter-spacing:0.05em;">Download PNG & Open WhatsApp</button>' +
          '<button type="button" id="rcModalCloseBtn" style="width:100%;padding:0.55rem;background:transparent;color:#9CA3AF;border:1px solid #343943;border-radius:6px;font-size:0.75rem;cursor:pointer;">Cancel</button>' +
        '</div>' +
      '</div>';

    document.body.appendChild(modal);

    document.getElementById('rcModalNativeShareBtn').onclick = async function () {
      try {
        if (navigator.canShare && navigator.canShare({ files: [file] })) {
          await navigator.share({
            title: "Aavishkar'27 Official Receipt",
            text: waText,
            files: [file]
          });
          modal.remove();
          return;
        }
      } catch (e) {
        if (e && e.name === 'AbortError') return;
      }
      triggerDownload(file, file.name);
      window.open(waUrl, '_blank');
      modal.remove();
    };

    document.getElementById('rcModalDownloadBtn').onclick = function () {
      triggerDownload(file, file.name);
      window.open(waUrl, '_blank');
      modal.remove();
    };

    document.getElementById('rcModalCloseBtn').onclick = function () {
      modal.remove();
    };
  }

  async function deliverFileToWhatsApp(file, waText, waUrl, fileKind, usedAsyncIframe) {
    // Web Share API Level 2 (attaches PNG image directly to WhatsApp on mobile)
    if (navigator.canShare && navigator.canShare({ files: [file] })) {
      try {
        await navigator.share({
          title: "Aavishkar'27 Official Receipt Voucher",
          text: waText,
          files: [file]
        });
        return;
      } catch (shareErr) {
        if (shareErr && shareErr.name === 'AbortError') return;
        // If user gesture expired due to async iframe render, present one-tap modal
        if (usedAsyncIframe && fileKind === 'image') {
          showMobileShareModal(file, waText, waUrl);
          return;
        }
      }
    }

    // Desktop / Clipboard fallback:
    triggerDownload(file, file.name);

    if (fileKind === 'image' && navigator.clipboard && window.ClipboardItem) {
      try {
        await navigator.clipboard.write([new ClipboardItem({ 'image/png': file })]);
      } catch (clipErr) { /* ignore clipboard denial */ }
    }

    window.open(waUrl, '_blank');
    if (fileKind === 'image') {
      showToast('✓ <strong>' + file.name + ' (1080×1350 px)</strong> rendered &amp; copied to clipboard! Press <strong>Ctrl+V</strong> in WhatsApp to attach the receipt image.');
    } else {
      showToast('✓ <strong>' + file.name + ' (4:5 Ratio)</strong> downloaded! Attach this PDF in the opened WhatsApp chat.');
    }
  }

  async function renderRemoteReceiptCanvas(receiptId) {
    return new Promise(function (resolve, reject) {
      var iframe = document.createElement('iframe');
      iframe.style.cssText = 'position:fixed;left:-9999px;top:0;width:800px;height:1050px;border:none;opacity:0;pointer-events:none;visibility:hidden;';

      var originBase = window.location.origin;
      var pathPrefix = '';
      var matchSubdir = window.location.pathname.match(/^(.*\/Aavishkar)\//i);
      if (matchSubdir) {
        pathPrefix = matchSubdir[1];
      }
      iframe.src = originBase + pathPrefix + '/receipt/' + encodeURIComponent(receiptId) + '/print?embed=1';

      var timeoutTimer = setTimeout(function () {
        cleanup();
        reject(new Error('Timed out rendering receipt preview.'));
      }, 15000);

      function cleanup() {
        clearTimeout(timeoutTimer);
        setTimeout(function () {
          if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
        }, 100);
      }

      iframe.onload = async function () {
        try {
          var iDoc = iframe.contentDocument || iframe.contentWindow.document;
          var iWin = iframe.contentWindow;
          var sheet = iDoc.getElementById('receiptSheet');
          if (!sheet) {
            throw new Error('Could not find #receiptSheet inside receipt print view.');
          }
          // Wait briefly for inline styles/layout inside iframe
          await new Promise(function (r) { setTimeout(r, 120); });
          var canvas = await captureElementToCanvas(sheet, iWin);
          cleanup();
          resolve(canvas);
        } catch (err) {
          cleanup();
          reject(err);
        }
      };

      iframe.onerror = function () {
        cleanup();
        reject(new Error('Failed to load receipt print frame.'));
      };

      document.body.appendChild(iframe);
    });
  }

  function createPdfFromCanvas(canvas) {
    var imgData = canvas.toDataURL('image/jpeg', 0.98);
    var JsPDFCtor = (window.jspdf && window.jspdf.jsPDF) || window.jsPDF;
    if (!JsPDFCtor) return null;
    var pdf = new JsPDFCtor({
      orientation: 'portrait',
      unit: 'mm',
      format: [210, 262.5] // Exact 4:5 (1080 x 1350) ratio
    });
    pdf.addImage(imgData, 'JPEG', 0, 0, 210, 262.5, undefined, 'FAST');
    return pdf;
  }

  window.AavishkarReceiptShare = {
    EXPORT_WIDTH: EXPORT_WIDTH,
    EXPORT_HEIGHT: EXPORT_HEIGHT,

    generateCanvasFromDom: async function () {
      var sheet = document.getElementById('receiptSheet');
      if (!sheet) throw new Error('Receipt sheet element (#receiptSheet) not found.');
      return await captureElementToCanvas(sheet, window);
    },

    saveImageFromDom: async function (filename, buttonEl) {
      var origHtml = buttonEl ? buttonEl.innerHTML : '';
      if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.innerHTML = '<span>Rendering 1080×1350 PNG...</span>';
      }
      try {
        var canvas = await this.generateCanvasFromDom();
        var blob = await canvasToPngBlob(canvas);
        triggerDownload(blob, filename);
        showToast('✓ Saved crisp <strong>' + filename + ' (1080×1350 px)</strong>!', 4000);
      } catch (err) {
        console.error('Image export failed:', err);
        alert('Could not generate PNG image: ' + err.message);
      } finally {
        if (buttonEl) {
          buttonEl.disabled = false;
          buttonEl.innerHTML = origHtml;
        }
      }
    },

    savePdfFromDom: async function (filename, buttonEl) {
      var origHtml = buttonEl ? buttonEl.innerHTML : '';
      if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.innerHTML = '<span>Saving PDF (4:5)...</span>';
      }
      try {
        var canvas = await this.generateCanvasFromDom();
        var pdf = createPdfFromCanvas(canvas);
        if (pdf) {
          pdf.save(filename);
          showToast('✓ Saved <strong>' + filename + ' (1080×1350 4:5 PDF)</strong>!', 4000);
        } else {
          window.print();
        }
      } catch (err) {
        console.error('PDF export failed:', err);
        window.print();
      } finally {
        if (buttonEl) {
          buttonEl.disabled = false;
          buttonEl.innerHTML = origHtml;
        }
      }
    },

    shareFromDom: async function (type, filename, waText, waUrl, buttonEl) {
      var origHtml = buttonEl ? buttonEl.innerHTML : '';
      if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.innerHTML = '<span>Generating 1080×1350...</span>';
      }
      try {
        var canvas = await this.generateCanvasFromDom();
        var file;
        if (type === 'pdf') {
          var pdf = createPdfFromCanvas(canvas);
          if (!pdf) throw new Error('jsPDF library missing.');
          file = new File([pdf.output('blob')], filename, { type: 'application/pdf' });
        } else {
          var blob = await canvasToPngBlob(canvas);
          file = new File([blob], filename, { type: 'image/png' });
        }
        await deliverFileToWhatsApp(file, waText, waUrl, type, false);
      } catch (err) {
        console.warn('WhatsApp share fallback:', err);
        window.open(waUrl, '_blank');
      } finally {
        if (buttonEl) {
          buttonEl.disabled = false;
          buttonEl.innerHTML = origHtml;
        }
      }
    },

    shareById: async function (receiptId, filename, waText, waUrl, buttonEl) {
      // If the receipt sheet for this page is directly embedded, capture directly without iframe!
      var localSheet = document.getElementById('receiptSheet');
      if (localSheet && localSheet.getAttribute('data-receipt-id') === String(receiptId)) {
        return this.shareFromDom('image', filename, waText, waUrl, buttonEl);
      }

      var origHtml = buttonEl ? buttonEl.innerHTML : '';
      if (buttonEl) {
        buttonEl.disabled = true;
        buttonEl.innerHTML = '<span>Preparing Image...</span>';
      }
      try {
        var canvas = await renderRemoteReceiptCanvas(receiptId);
        var blob = await canvasToPngBlob(canvas);
        var file = new File([blob], filename, { type: 'image/png' });
        await deliverFileToWhatsApp(file, waText, waUrl, 'image', true);
      } catch (err) {
        console.warn('Remote receipt image share failed, falling back to WhatsApp text:', err);
        window.open(waUrl, '_blank');
      } finally {
        if (buttonEl) {
          buttonEl.disabled = false;
          buttonEl.innerHTML = origHtml;
        }
      }
    }
  };
})(window, document);
