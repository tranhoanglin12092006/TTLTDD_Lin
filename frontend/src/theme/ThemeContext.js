import React, { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import { AccessibilityInfo, useColorScheme } from 'react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { darkColors, lightColors } from './colors';
import { radius, shadows, spacing, typography } from './tokens';

const THEME_STORAGE_KEY = '@brew_atelier_theme_pref_v1';
const ThemeContext = createContext(null);

export function ThemeProvider({ children }) {
  const systemScheme = useColorScheme();
  // 'system' | 'light' | 'dark'
  const [preference, setPreference] = useState('light');
  const [reduceMotion, setReduceMotion] = useState(false);

  useEffect(() => {
    AsyncStorage.getItem(THEME_STORAGE_KEY)
      .then((val) => {
        if (val === 'light' || val === 'dark' || val === 'system') {
          setPreference(val);
        }
      })
      .catch(() => {});

    AccessibilityInfo.isReduceMotionEnabled()
      .then((enabled) => setReduceMotion(Boolean(enabled)))
      .catch(() => {});

    const sub = AccessibilityInfo.addEventListener?.('reduceMotionChanged', (enabled) => {
      setReduceMotion(Boolean(enabled));
    });
    return () => sub?.remove?.();
  }, []);

  const setThemePreference = useCallback((nextPref) => {
    setPreference(nextPref);
    AsyncStorage.setItem(THEME_STORAGE_KEY, nextPref).catch(() => {});
  }, []);

  const toggleDarkMode = useCallback(() => {
    const nextIsDark = preference === 'dark' || (preference === 'system' && systemScheme === 'dark');
    setThemePreference(nextIsDark ? 'light' : 'dark');
  }, [preference, setThemePreference, systemScheme]);

  const isDark =
    preference === 'dark' || (preference === 'system' && systemScheme === 'dark');

  const value = useMemo(
    () => ({
      colors: isDark ? darkColors : lightColors,
      isDark,
      preference,
      setThemePreference,
      toggleDarkMode,
      reduceMotion,
      spacing,
      radius,
      typography,
      shadows,
    }),
    [isDark, preference, reduceMotion, setThemePreference, toggleDarkMode]
  );

  return <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>;
}

export function useTheme() {
  const ctx = useContext(ThemeContext);
  if (!ctx) {
    return {
      colors: lightColors,
      isDark: false,
      preference: 'light',
      setThemePreference: () => {},
      toggleDarkMode: () => {},
      reduceMotion: false,
      spacing,
      radius,
      typography,
      shadows,
    };
  }
  return ctx;
}
