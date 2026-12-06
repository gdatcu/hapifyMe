import React from 'react';
import { vi } from 'vitest';

const mapProps = (props: Record<string, any>) => {
  const {
    testID,
    accessibilityLabel,
    accessibilityRole,
    onPress,
    onLongPress,
    onChangeText,
    disabled,
    placeholder,
    value,
    secureTextEntry,
    children,
    style: _style,
    contentContainerStyle: _ccs,
    placeholderTextColor: _ptc,
    autoCapitalize: _ac,
    autoCorrect: _acorr,
    behavior: _behavior,
    keyboardShouldPersistTaps: _kspt,
    showsHorizontalScrollIndicator: _shsi,
    showsVerticalScrollIndicator: _svsi,
    numberOfLines: _nol,
    activeOpacity: _ao,
    ...rest
  } = props;

  return {
    'data-testid': testID,
    'aria-label': accessibilityLabel,
    role: accessibilityRole,
    onClick: disabled ? undefined : onPress,
    onDoubleClick: disabled ? undefined : onLongPress,
    disabled,
    placeholder,
    value,
    type: secureTextEntry ? 'password' : undefined,
    onChange: onChangeText
      ? (e: React.ChangeEvent<HTMLInputElement>) => onChangeText(e.target.value)
      : undefined,
    children,
    rest,
  };
};

export const View: React.FC<any> = ({ testID, accessibilityLabel, children }) => (
  <div data-testid={testID} aria-label={accessibilityLabel}>
    {children}
  </div>
);

export const Text: React.FC<any> = ({ testID, accessibilityLabel, onPress, children }) => (
  <span data-testid={testID} aria-label={accessibilityLabel} onClick={onPress}>
    {children}
  </span>
);

export const TextInput: React.FC<any> = (props) => {
  const mapped = mapProps(props);
  return (
    <input
      data-testid={mapped['data-testid']}
      aria-label={mapped['aria-label']}
      placeholder={mapped.placeholder}
      value={mapped.value ?? ''}
      type={mapped.type || 'text'}
      onChange={mapped.onChange}
      disabled={mapped.disabled}
    />
  );
};

export const TouchableOpacity: React.FC<any> = (props) => {
  const mapped = mapProps(props);
  return (
    <button
      type="button"
      data-testid={mapped['data-testid']}
      aria-label={mapped['aria-label']}
      role={mapped.role || 'button'}
      onClick={mapped.onClick}
      onDoubleClick={mapped.onDoubleClick}
      disabled={mapped.disabled}
    >
      {mapped.children}
    </button>
  );
};

export const ScrollView: React.FC<any> = ({ testID, children }) => (
  <div data-testid={testID}>{children}</div>
);

export const KeyboardAvoidingView: React.FC<any> = ({ testID, children }) => (
  <div data-testid={testID}>{children}</div>
);

export const ActivityIndicator: React.FC<any> = ({ testID }) => (
  <div role="progressbar" data-testid={testID || 'activity-indicator'} />
);

export const Image: React.FC<any> = ({ testID, source, accessibilityLabel }) => (
  <img
    data-testid={testID}
    src={typeof source === 'object' ? source?.uri : ''}
    alt={accessibilityLabel || ''}
  />
);

export const Modal: React.FC<any> = ({ visible, children, testID }) =>
  visible ? (
    <div role="dialog" data-testid={testID}>
      {children}
    </div>
  ) : null;

export const FlatList: React.FC<any> = ({
  data = [],
  renderItem,
  ListHeaderComponent,
  ListEmptyComponent,
  testID,
}) => (
  <div data-testid={testID}>
    {typeof ListHeaderComponent === 'function' ? ListHeaderComponent() : ListHeaderComponent}
    {data.length === 0 && ListEmptyComponent
      ? typeof ListEmptyComponent === 'function'
        ? ListEmptyComponent()
        : ListEmptyComponent
      : data.map((item: any, index: number) => (
          <React.Fragment key={item?.id ?? index}>
            {renderItem({ item, index })}
          </React.Fragment>
        ))}
  </div>
);

export const RefreshControl: React.FC<any> = () => null;

export const StyleSheet = {
  create: <T extends Record<string, any>>(styles: T): T => styles,
  flatten: (style: any) => style,
};

export const Platform = {
  OS: 'android',
  select: (options: Record<string, any>) => options.android ?? options.default,
};

export const Alert = {
  alert: vi.fn(),
};

export const Dimensions = {
  get: () => ({ width: 390, height: 844 }),
};

export default {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  KeyboardAvoidingView,
  ActivityIndicator,
  Image,
  Modal,
  FlatList,
  RefreshControl,
  StyleSheet,
  Platform,
  Alert,
  Dimensions,
};
