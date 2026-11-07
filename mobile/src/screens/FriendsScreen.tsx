import React, { useState, useEffect } from 'react';
import {
  View,
  Text,
  FlatList,
  Image,
  TouchableOpacity,
  StyleSheet,
  ActivityIndicator,
  Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { colors } from '../theme/colors';
import { api, getFullImageUrl } from '../services/api';
import { useAuth } from '../context/AuthContext';
import { User } from '../types';

export const FriendsScreen = ({ navigation }: any) => {
  const { user } = useAuth();
  const [activeTab, setActiveTab] = useState<'friends' | 'requests'>('friends');
  const [friends, setFriends] = useState<User[]>([]);
  const [requests, setRequests] = useState<any[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [actionLoadingId, setActionLoadingId] = useState<string | null>(null);

  const fetchFriends = async () => {
    if (!user) return;
    try {
      const res = await api.get(`/users/${user.username}/friends`);
      if (res.data?.success && res.data?.data) {
        setFriends(res.data.data.friends || []);
      }
    } catch (e) {
      console.warn('Failed to load friends:', e);
    }
  };

  const fetchRequests = async () => {
    try {
      const res = await api.get('/friends/requests');
      if (res.data?.success && res.data?.data) {
        setRequests(res.data.data.requests || []);
      }
    } catch (e) {
      console.warn('Failed to load requests:', e);
    }
  };

  const loadData = async () => {
    setIsLoading(true);
    await Promise.all([fetchFriends(), fetchRequests()]);
    setIsLoading(false);
  };

  useEffect(() => {
    loadData();
  }, [user]);

  const handleRespondRequest = async (senderUsername: string, action: 'accept' | 'ignore') => {
    setActionLoadingId(senderUsername);
    try {
      const res = await api.post('/friends/respond', {
        username: senderUsername,
        action,
      });

      if (res.data?.success) {
        Alert.alert('Success', action === 'accept' ? 'Friend request accepted!' : 'Request ignored.');
        setRequests(prev => prev.filter(r => r.username !== senderUsername));
        if (action === 'accept') {
          fetchFriends();
        }
      } else {
        Alert.alert('Notice', res.data?.message || 'Action failed');
      }
    } catch (e: any) {
      Alert.alert('Error', e.response?.data?.message || 'Could not process request');
    } finally {
      setActionLoadingId(null);
    }
  };

  const handleRemoveFriend = (targetUsername: string, name: string) => {
    Alert.alert(
      'Remove Friend',
      `Are you sure you want to remove ${name} from your friends?`,
      [
        { text: 'Cancel', style: 'cancel' },
        {
          text: 'Remove',
          style: 'destructive',
          onPress: async () => {
            setActionLoadingId(targetUsername);
            try {
              const res = await api.delete(`/friends/${targetUsername}`);
              if (res.data?.success) {
                setFriends(prev => prev.filter(f => f.username !== targetUsername));
              }
            } catch (e) {
              Alert.alert('Error', 'Failed to remove friend');
            } finally {
              setActionLoadingId(null);
            }
          },
        },
      ]
    );
  };

  const renderFriendItem = ({ item }: { item: User }) => (
    <View style={styles.card}>
      <Image
        source={{ uri: getFullImageUrl(item.avatar || item.profile_pic) }}
        style={styles.avatar}
      />
      <View style={styles.cardInfo}>
        <Text style={styles.name}>{item.name || `${item.first_name} ${item.last_name}`}</Text>
        <Text style={styles.handle}>@{item.username}</Text>
      </View>
      <View style={styles.actionRow}>
        <TouchableOpacity
          style={styles.msgBtn}
          onPress={() => navigation.navigate('Chat', { username: item.username, name: item.name })}
        >
          <Ionicons name="chatbubble-outline" size={16} color={colors.primary} />
        </TouchableOpacity>
        <TouchableOpacity
          style={styles.removeBtn}
          onPress={() => handleRemoveFriend(item.username, item.name || item.username)}
          disabled={actionLoadingId === item.username}
        >
          <Ionicons name="person-remove-outline" size={16} color="#ef4444" />
        </TouchableOpacity>
      </View>
    </View>
  );

  const renderRequestItem = ({ item }: { item: any }) => (
    <View style={styles.card}>
      <Image
        source={{ uri: getFullImageUrl(item.avatar || item.profile_pic) }}
        style={styles.avatar}
      />
      <View style={styles.cardInfo}>
        <Text style={styles.name}>{item.name || `${item.first_name} ${item.last_name}`}</Text>
        <Text style={styles.handle}>@{item.username} · {item.time_ago || 'Recent'}</Text>
      </View>
      <View style={styles.requestActions}>
        <TouchableOpacity
          style={styles.acceptBtn}
          onPress={() => handleRespondRequest(item.username, 'accept')}
          disabled={actionLoadingId === item.username}
        >
          {actionLoadingId === item.username ? (
            <ActivityIndicator size="small" color="#0f172a" />
          ) : (
            <Text style={styles.acceptBtnText}>Accept</Text>
          )}
        </TouchableOpacity>
        <TouchableOpacity
          style={styles.declineBtn}
          onPress={() => handleRespondRequest(item.username, 'ignore')}
          disabled={actionLoadingId === item.username}
        >
          <Text style={styles.declineBtnText}>Decline</Text>
        </TouchableOpacity>
      </View>
    </View>
  );

  return (
    <View style={styles.container}>
      {/* Top Segment Tabs */}
      <View style={styles.tabBar}>
        <TouchableOpacity
          style={[styles.tab, activeTab === 'friends' && styles.tabActive]}
          onPress={() => setActiveTab('friends')}
        >
          <Text style={[styles.tabText, activeTab === 'friends' && styles.tabTextActive]}>
            Friends ({friends.length})
          </Text>
        </TouchableOpacity>
        <TouchableOpacity
          style={[styles.tab, activeTab === 'requests' && styles.tabActive]}
          onPress={() => setActiveTab('requests')}
        >
          <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
            <Text style={[styles.tabText, activeTab === 'requests' && styles.tabTextActive]}>
              Requests
            </Text>
            {requests.length > 0 && (
              <View style={styles.badge}>
                <Text style={styles.badgeText}>{requests.length}</Text>
              </View>
            )}
          </View>
        </TouchableOpacity>
      </View>

      {/* Content */}
      {isLoading ? (
        <View style={styles.center}>
          <ActivityIndicator size="large" color={colors.primary} />
        </View>
      ) : activeTab === 'friends' ? (
        <FlatList
          data={friends}
          keyExtractor={(item) => item.username}
          renderItem={renderFriendItem}
          contentContainerStyle={{ padding: 16 }}
          ListEmptyComponent={
            <View style={styles.empty}>
              <Ionicons name="people-outline" size={50} color={colors.textLight} />
              <Text style={styles.emptyTitle}>No Friends Yet</Text>
              <Text style={styles.emptySubtitle}>Use the Search tab to find and connect with people!</Text>
            </View>
          }
        />
      ) : (
        <FlatList
          data={requests}
          keyExtractor={(item) => item.username}
          renderItem={renderRequestItem}
          contentContainerStyle={{ padding: 16 }}
          ListEmptyComponent={
            <View style={styles.empty}>
              <Ionicons name="mail-open-outline" size={50} color={colors.textLight} />
              <Text style={styles.emptyTitle}>No Pending Requests</Text>
              <Text style={styles.emptySubtitle}>You're all caught up on new friend requests.</Text>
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
  tabBar: {
    flexDirection: 'row',
    backgroundColor: colors.cardBackground,
    borderBottomWidth: 1,
    borderBottomColor: colors.borderSubtle,
    paddingHorizontal: 16,
  },
  tab: {
    flex: 1,
    paddingVertical: 14,
    alignItems: 'center',
    borderBottomWidth: 2,
    borderBottomColor: 'transparent',
  },
  tabActive: {
    borderBottomColor: colors.primary,
  },
  tabText: {
    color: colors.textMuted,
    fontSize: 15,
    fontWeight: '600',
  },
  tabTextActive: {
    color: colors.primary,
    fontWeight: '700',
  },
  badge: {
    backgroundColor: '#ef4444',
    borderRadius: 10,
    paddingHorizontal: 6,
    paddingVertical: 1,
  },
  badgeText: {
    color: '#ffffff',
    fontSize: 11,
    fontWeight: '800',
  },
  center: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
  },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.cardBackground,
    borderRadius: 14,
    padding: 14,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: colors.cardBorder,
  },
  avatar: {
    width: 46,
    height: 46,
    borderRadius: 23,
    backgroundColor: colors.borderSubtle,
  },
  cardInfo: {
    flex: 1,
    marginLeft: 12,
  },
  name: {
    color: colors.text,
    fontSize: 15,
    fontWeight: '700',
  },
  handle: {
    color: colors.textMuted,
    fontSize: 13,
    marginTop: 2,
  },
  actionRow: {
    flexDirection: 'row',
    gap: 8,
  },
  msgBtn: {
    padding: 8,
    borderRadius: 8,
    backgroundColor: 'rgba(56, 189, 248, 0.1)',
  },
  removeBtn: {
    padding: 8,
    borderRadius: 8,
    backgroundColor: 'rgba(239, 68, 68, 0.1)',
  },
  requestActions: {
    flexDirection: 'row',
    gap: 8,
  },
  acceptBtn: {
    backgroundColor: colors.primary,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 8,
  },
  acceptBtnText: {
    color: '#0f172a',
    fontSize: 13,
    fontWeight: '700',
  },
  declineBtn: {
    backgroundColor: colors.inputBackground,
    borderWidth: 1,
    borderColor: colors.borderSubtle,
    paddingHorizontal: 12,
    paddingVertical: 7,
    borderRadius: 8,
  },
  declineBtnText: {
    color: colors.textMuted,
    fontSize: 13,
    fontWeight: '600',
  },
  empty: {
    alignItems: 'center',
    paddingTop: 80,
    paddingHorizontal: 30,
  },
  emptyTitle: {
    color: colors.text,
    fontSize: 17,
    fontWeight: '700',
    marginTop: 14,
  },
  emptySubtitle: {
    color: colors.textMuted,
    fontSize: 14,
    textAlign: 'center',
    marginTop: 6,
  },
});
