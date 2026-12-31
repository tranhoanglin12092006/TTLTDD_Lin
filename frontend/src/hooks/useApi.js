import { useCallback, useEffect, useRef, useState } from 'react';

/**
 * Hook gọi API chuẩn có loading, error, data và tự động hủy request khi unmount (AbortController)
 */
export function useApi(apiFn, { immediate = true, initialData = null } = {}) {
  const [data, setData] = useState(initialData);
  const [loading, setLoading] = useState(immediate);
  const [error, setError] = useState(null);
  const controllerRef = useRef(null);

  const execute = useCallback(
    async (...args) => {
      if (controllerRef.current) {
        controllerRef.current.abort();
      }
      const controller = new AbortController();
      controllerRef.current = controller;

      setLoading(true);
      setError(null);
      try {
        const res = await apiFn(...args, controller.signal);
        setData(res);
        return res;
      } catch (err) {
        if (err?.code === 'ERR_CANCELED' || err?.name === 'CanceledError') {
          return null;
        }
        const msg = err?.message || 'Đã xảy ra lỗi khi tải dữ liệu.';
        setError(msg);
        return null;
      } finally {
        setLoading(false);
      }
    },
    [apiFn]
  );

  useEffect(() => {
    if (immediate) {
      execute();
    }
    return () => {
      if (controllerRef.current) {
        controllerRef.current.abort();
      }
    };
  }, [immediate, execute]);

  return { data, setData, loading, error, refetch: execute };
}
