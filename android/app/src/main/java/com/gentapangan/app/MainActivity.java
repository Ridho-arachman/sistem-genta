package com.gentapangan.app;

import android.os.Bundle;
import android.webkit.WebSettings;
import android.webkit.WebView;
import com.getcapacitor.BridgeActivity;
import com.getcapacitor.LocationGuardPlugin;

public class MainActivity extends BridgeActivity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        // Daftarkan plugin kustom LocationGuard sebelum inisialisasi bridge
        registerPlugin(LocationGuardPlugin.class);
        super.onCreate(savedInstanceState);
        WebSettings webSettings = getBridge().getWebView().getSettings();
        webSettings.setGeolocationEnabled(true);
        webSettings.setMediaPlaybackRequiresUserGesture(false);
        webSettings.setUserAgentString(webSettings.getUserAgentString() + " GentaCapacitor/1.0");
    }

    @Override
    public void onBackPressed() {
        WebView webView = getBridge().getWebView();
        if (webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }
}