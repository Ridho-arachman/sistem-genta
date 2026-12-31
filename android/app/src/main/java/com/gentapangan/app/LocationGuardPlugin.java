package com.gentapangan.app;

import android.app.AppOpsManager;
import android.content.Context;
import android.location.Location;
import android.location.LocationManager;
import android.os.Build;
import android.provider.Settings;

import com.getcapacitor.JSArray;
import com.getcapacitor.JSObject;
import com.getcapacitor.annotation.CapacitorPlugin;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;

import java.util.List;

@CapacitorPlugin
public class LocationGuardPlugin extends Plugin {

    @PluginMethod
    public void getStatus(PluginCall call) {
        JSObject result = new JSObject();
        boolean mocked = false;
        boolean developerOptions = false;
        StringBuilder details = new StringBuilder();

        try {
            // developerOptions sebagai informasi tambahan (tidak menentukan blokir)
            try {
                developerOptions = Settings.Global.getInt(getContext().getContentResolver(), Settings.Global.DEVELOPMENT_SETTINGS_ENABLED, 0) == 1
                        || Settings.Global.getInt(getContext().getContentResolver(), Settings.Global.ADB_ENABLED, 0) == 1;
            } catch (Exception e) {
                details.append("developerOptions check error: ").append(e.getMessage()).append("; ");
            }
            result.put("developerOptions", developerOptions);

            // Deteksi mock lokasi via LocationManager (provider GPS / network / fused)
            LocationManager locationManager =
                    (LocationManager) getContext().getSystemService(Context.LOCATION_SERVICE);
            if (locationManager != null) {
                List<String> providers = locationManager.getProviders(true);
                for (String provider : providers) {
                    try {
                        Location last = locationManager.getLastKnownLocation(provider);
                        if (last != null) {
                            boolean isMock = false;
                            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
                                // API 31+
                                isMock = last.isMock();
                            } else {
                                // API < 31 (deprecated, disisipi)
                                isMock = last.isFromMockProvider();
                            }
                            if (isMock) {
                                mocked = true;
                                details.append("mocked location detected via provider ").append(provider).append("; ");
                                break;
                            }
                        }
                    } catch (SecurityException e) {
                        details.append("no location permission for provider ").append(provider).append("; ");
                    } catch (Exception e) {
                        details.append("provider ").append(provider).append(" check error: ").append(e.getMessage()).append("; ");
                    }
                }
            } else {
                details.append("LocationManager unavailable; ");
            }

            // Cek AppOpsManager OPSTR_MOCK_LOCATION untuk aplikasi ini
            try {
                AppOpsManager appOps =
                        (AppOpsManager) getContext().getSystemService(Context.APP_OPS_SERVICE);
                if (appOps != null) {
                    String packageName = getContext().getPackageName();
                    int mode = appOps.checkOpNoThrow(AppOpsManager.OPSTR_MOCK_LOCATION,
                            android.os.Process.myUid(), packageName);
                    // AppOpsManager.MODE_ALLOWED == 0
                    if (mode == AppOpsManager.MODE_ALLOWED) {
                        // Izin mock location diperbolehkan untuk aplikasi ini (indikator, bukan blokir tunggal)
                        details.append("mock location op allowed for app; ");
                    }
                }
            } catch (Exception e) {
                details.append("AppOps check error: ").append(e.getMessage()).append("; ");
            }

            // Cek Settings.Secure.ALLOW_MOCK_LOCATION bila relevan (indikasi sistem)
            try {
                int allowMock = Settings.Secure.getInt(getContext().getContentResolver(),
                        Settings.Secure.ALLOW_MOCK_LOCATION, 0);
                if (allowMock == 1) {
                    details.append("system mock location allowed; ");
                }
            } catch (Exception e) {
                details.append("Settings.Secure check error: ").append(e.getMessage()).append("; ");
            }

        } catch (Exception e) {
            details.append("unexpected error: ").append(e.getMessage()).append("; ");
        }

        result.put("mocked", mocked);
        result.put("details", details.length() > 0 ? details.toString() : "no mock indicators");
        call.resolve(result);
    }
}
