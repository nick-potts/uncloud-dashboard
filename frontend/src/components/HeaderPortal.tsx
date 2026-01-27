import {
  createContext,
  useContext,
  useState,
  useEffect,
  type ReactNode,
} from "react";

interface HeaderPortalContextValue {
  leftContent: ReactNode;
  setLeftContent: (content: ReactNode) => void;
}

const HeaderPortalContext = createContext<HeaderPortalContextValue | null>(
  null,
);

export function HeaderPortalProvider({ children }: { children: ReactNode }) {
  const [leftContent, setLeftContent] = useState<ReactNode>(null);

  return (
    <HeaderPortalContext.Provider value={{ leftContent, setLeftContent }}>
      {children}
    </HeaderPortalContext.Provider>
  );
}

export function useHeaderPortal() {
  const context = useContext(HeaderPortalContext);
  if (!context) {
    throw new Error(
      "useHeaderPortal must be used within a HeaderPortalProvider",
    );
  }
  return context;
}

export function HeaderPortalLeft({ children }: { children: ReactNode }) {
  const { setLeftContent } = useHeaderPortal();

  useEffect(() => {
    setLeftContent(children);
    return () => setLeftContent(null);
  }, [children, setLeftContent]);

  return null;
}
