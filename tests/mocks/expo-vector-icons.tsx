import React from 'react';

export const Ionicons: React.FC<{ name?: string; size?: number; color?: string }> = ({ name }) => (
  <span data-testid={`icon-${name || 'unknown'}`} aria-hidden="true" />
);
