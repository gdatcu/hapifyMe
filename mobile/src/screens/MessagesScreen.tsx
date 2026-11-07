import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  FlatList,
  Image,
  StyleSheet,
  TouchableOpacity,
  ActivityIndicator,
  RefreshControl,
} from 'react-native';
import { Conversation } from '../types';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';

export const MessagesScreen = ({ navigation }: any) => {
  const [conversations, setConversations] = useState<Conversation[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [isRefreshing, setIsRefreshing] = useState(false);

  const fetchConversations = async () => {
    try {
      const res = await api.get('/messages/conversations');
      if (res.data?.success) {
        setConversations(res.data.data);
      }
    } catch (e) {
      console.warn('Error loading conversations:', e);
    } finally {
      setIsLoading(false);
      setIsRefreshing(false);
    }
  };

  useEffect(() => {
    fetchConversations();
  }, []);

  return (
    <View style={styles.container}>
      {isLoading ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.primary} />
        </View>
      ) : (
        <FlatList
          data={conversations}
          keyExtractor={(item) => item.partner.username}
          renderItem={({ item }) => (
            <TouchableOpacity
              style={styles.chatRow}
              activeOpacity={0.7}
              onPress={() => navigation.navigate('Chat', { username: item.partner.username, name: item.partner.name })}
            >
              <Image
                source={{ uri: getFullImageUrl(item.partner.avatar) }}
                style={styles.avatar}
              />
              <View style={styles.rowContent}>
                <View style={styles.topRow}>
                  <Text style={styles.name}>{item.partner.name}</Text>
                  <Text style={styles.date}>{item.latest_message.date.slice(11, 16)}</Text>
                </View>
                <View style={styles.bottomRow}>
                  <Text
                    style={[
                      styles.snippet,
                      item.unread_count > 0 && styles.unreadSnippet,
                    ]}
                    numberOfLines={1}
                  >
                    {item.is_typing ? (
                      <Text style={{ color: colors.primary, fontStyle: 'italic' }}>typing...</Text>
                    ) : (
                      item.latest_message.body
                    )}
                  </Text>
                  {item.unread_count > 0 && (
                    <View style={styles.badge}>
                      <Text style={styles.badgeText}>{item.unread_count}</Text>
                    </View>
                  )}
                </View>
              </View>
            </TouchableOpacity>
          )}
          refreshControl={
            <RefreshControl
              refreshing={isRefreshing}
              onRefresh={() => {
                setIsRefreshing(true);
                fetchConversations();
              }}
              tintColor={colors.primary}
            />
          }
          ListEmptyComponent={
            <View style={styles.centerEmpty}>
              <Text style={styles.emptyTitle}>No messages yet</Text>
              <Text style={styles.emptySub}>Connect with friends to start chatting!</Text>
            </View>
          }
        />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: colors.background,
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  centerEmpty: {
    paddingTop: 80,
    alignItems: 'center',
  },
  emptyTitle: {
    color: colors.text,
    fontSize: 18,
    fontWeight: '700',
  },
  emptySub: {
    color: colors.textMuted,
    fontSize: 14,
    marginTop: 6,
  },
  chatRow: {
    flexDirection: 'row',
    alignItems: 'center',
    padding: 16,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
  },
  avatar: {
    width: 52,
    height: 52,
    borderRadius: 26,
    marginRight: 14,
    borderWidth: 1.5,
    borderColor: colors.primary,
  },
  rowContent: {
    flex: 1,
  },
  topRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: 4,
  },
  name: {
    color: colors.text,
    fontSize: 16,
    fontWeight: '700',
  },
  date: {
    color: colors.textLight,
    fontSize: 12,
  },
  bottomRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  snippet: {
    color: colors.textMuted,
    fontSize: 14,
    flex: 1,
    marginRight: 8,
  },
  unreadSnippet: {
    color: colors.text,
    fontWeight: '700',
  },
  badge: {
    backgroundColor: colors.primary,
    borderRadius: 12,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  badgeText: {
    color: '#0f172a',
    fontSize: 12,
    fontWeight: '800',
  },
});
